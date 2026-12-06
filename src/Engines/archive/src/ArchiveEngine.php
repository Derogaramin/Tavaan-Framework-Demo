<?php

declare(strict_types=1);

namespace Tavaan\Engines\Archive;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Archive\Exceptions\ArchiveEngineException;
use Tavaan\Engines\File\FileEngine;

/**
 * موتور ۱۰ — Archive: بستهٔ ZIP (phase 90، io).
 *
 * ساخت/استخراج ZIP با ZipArchive روی مسیرهای امن موتور File.
 * مهارهای امنیتی: zip-slip (اعتبارسنجی نام هر مدخل)، zip-bomb (سقف اندازه/تعداد/نسبت)،
 * و رد مدخل‌های سیم‌لینک. وابستگی: engine.file.
 */
final class ArchiveEngine extends AbstractEngine
{
    private const int MAX_ENTRIES = 10000;
    private const int MAX_ENTRY_SIZE = 268435456; // 256 MiB
    private const int MAX_TOTAL_SIZE = 536870912; // 512 MiB
    private const int MAX_RATIO = 100;

    public function __construct(private readonly FileEngine $file)
    {
    }

    /** ساخت ZIP؛ نگاشت نام درون‌بسته → محتوا. @param array<string, string> $files */
    public function zipCreate(string $zipRelative, array $files): void
    {
        $this->file->ensureDirectory(dirname($zipRelative));
        $zipPath = $this->file->safePath($zipRelative);
        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            ArchiveEngineException::raise('شکست ساخت ZIP — zip create failure: ' . $zipRelative, ['zip' => $zipRelative]);
        }
        try {
            foreach ($files as $name => $content) {
                $this->assertEntryName($name, $zipRelative);
                if ($zip->addFromString($name, $content) !== true) {
                    ArchiveEngineException::raise('شکست افزودن به ZIP — zip add failure: ' . $name, ['name' => $name]);
                }
            }
            if ($zip->close() !== true) {
                ArchiveEngineException::raise('شکست بستن ZIP — zip close failure: ' . $zipRelative, ['zip' => $zipRelative]);
            }
        } catch (\Throwable $e) {
            @$zip->close();
            throw $e;
        }
    }

    /** استخراج امن ZIP به دایرکتوری مقصد (در ریشهٔ مجاز). */
    public function zipExtract(string $zipRelative, string $destRelative): void
    {
        $zipPath = $this->file->safePath($zipRelative);
        $destPath = $this->file->safePath($destRelative);
        if (!is_file($zipPath)) {
            ArchiveEngineException::raise('بسته یافت نشد — archive not found: ' . $zipRelative, ['zip' => $zipRelative]);
        }
        $this->file->ensureDirectory($destRelative);
        $zip = new \ZipArchive();
        if ($zip->open($zipPath) !== true) {
            ArchiveEngineException::raise('شکست گشودن ZIP — zip open failure: ' . $zipRelative, ['zip' => $zipRelative]);
        }
        try {
            $this->extractEntries($zip, $destPath, $zipRelative);
        } finally {
            $zip->close();
        }
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.archive',
            version: '0.1.0',
            name: 'Archive',
            persianName: 'بسته',
            contract: 'EngineContract',
            layer: 2,
            phase: 90,
            group: 'io',
            dependsOn: ['engine.file'],
        );
    }

    private function extractEntries(\ZipArchive $zip, string $dest, string $zipRel): void
    {
        $count = $zip->count();
        if ($count > self::MAX_ENTRIES) {
            ArchiveEngineException::raise('سقف تعداد مدخل — zip too many entries: ' . $count, ['zip' => $zipRel, 'count' => $count]);
        }
        $totalUncompressed = 0;
        $totalCompressed = 0;
        for ($i = 0; $i < $count; $i++) {
            $stat = $zip->statIndex($i);
            if ($stat === false) {
                ArchiveEngineException::raise('خواندن مدخل ZIP شکست خورد — stat failure: index ' . $i, ['zip' => $zipRel, 'index' => $i]);
            }
            $name = (string) $stat['name'];
            $this->assertEntryName($name, $zipRel);
            $uncompressed = (int) ($stat['size'] ?? 0);
            $compressed = (int) ($stat['comp_size'] ?? 0);
            if ($uncompressed > self::MAX_ENTRY_SIZE) {
                ArchiveEngineException::raise('مدخل بیش از حد بزرگ — entry too large: ' . $name, ['zip' => $zipRel, 'name' => $name]);
            }
            $totalUncompressed += $uncompressed;
            $totalCompressed += $compressed;
            if ($totalUncompressed > self::MAX_TOTAL_SIZE) {
                ArchiveEngineException::raise('بمب ZIP (حجم کل) — zip bomb total size: ' . $zipRel, ['zip' => $zipRel]);
            }
            if ($compressed > 0 && ($uncompressed / $compressed) > self::MAX_RATIO) {
                ArchiveEngineException::raise('بمب ZIP (نسبت فشرده‌سازی) — zip bomb ratio: ' . $name, ['zip' => $zipRel, 'name' => $name]);
            }
            if ($this->isSymlinkEntry($zip, $i)) {
                continue; // سیم‌لینک هرگز استخراج نمی‌شود
            }
            if ($zip->extractTo($dest, [$name]) === false) {
                ArchiveEngineException::raise('شکست استخراج مدخل — zip extract failure: ' . $name, ['zip' => $zipRel, 'name' => $name]);
            }
        }
    }

    private function assertEntryName(string $name, string $zipRel): void
    {
        if ($name === '') {
            ArchiveEngineException::raise('نام مدخل خالی — empty entry name', ['zip' => $zipRel]);
        }
        if (str_starts_with($name, '/') || str_starts_with($name, '\\')) {
            ArchiveEngineException::raise('نام مدخل مطلق — absolute entry: ' . $name, ['zip' => $zipRel, 'name' => $name]);
        }
        if (preg_match('/[\x00-\x1F\x7F]/', $name) === 1) {
            ArchiveEngineException::raise('نویسهٔ کنترلی در نام — control char in name: ' . $name, ['zip' => $zipRel, 'name' => $name]);
        }
        foreach (preg_split('#[/\\\\]#', $name) as $segment) {
            if ($segment === '..') {
                ArchiveEngineException::raise('zip-slip مسدود — path traversal entry: ' . $name, ['zip' => $zipRel, 'name' => $name]);
            }
        }
    }

    private function isSymlinkEntry(\ZipArchive $zip, int $index): bool
    {
        $opsys = 0;
        $attr = 0;
        if (!$zip->getExternalAttributesIndex($index, $opsys, $attr)) {
            return false;
        }
        if ($opsys !== \ZipArchive::OPSYS_UNIX) {
            return false; // تنها ویژگی‌های Unix حالت فایل را در خود دارند
        }

        return (($attr >> 16) & 0xF000) === 0120000; // S_IFLNK
    }
}
