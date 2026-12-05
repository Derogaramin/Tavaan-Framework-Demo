<?php

declare(strict_types=1);

namespace Tavaan\Engines\Archive;
use Tavaan\Engines\File\FileEngine;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۱۰ — Archive: بستهٔ ZIP (phase 90، io).
 *
 * ساخت/استخراج ZIP با ZipArchive روی مسیرهای امن موتور File.
 * وابستگی: engine.file.
 */
final class ArchiveEngine extends AbstractEngine
{
    public function __construct(private readonly FileEngine $file)
    {
    }

    /** ساخت ZIP؛ نگاشت نام درون‌بسته → محتوا. @param array<string, string> $files */
    public function zipCreate(string $zipRelative, array $files): void
    {
        $zipPath = $this->file->safePath($zipRelative);
        $this->file->ensureDirectory(dirname($zipRelative)); // دایرکتوری بسته
        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            \Tavaan\Exception\Infrastructure\FileWrite::raise('شکست ساخت ZIP — zip create failure: ' . $zipRelative, ['zip' => $zipRelative]);
        }
        foreach ($files as $name => $content) {
            if ($zip->addFromString($name, $content) !== true) {
                $zip->close();
                \Tavaan\Exception\Infrastructure\FileWrite::raise('شکست افزودن به ZIP — zip add failure: ' . $name, ['name' => $name]);
            }
        }
        if ($zip->close() !== true) {
            \Tavaan\Exception\Infrastructure\FileWrite::raise('شکست بستن ZIP — zip close failure: ' . $zipRelative, ['zip' => $zipRelative]);
        }
    }

    /** استخراج ZIP به دایرکتوری مقصد (در ریشهٔ مجاز). */
    public function zipExtract(string $zipRelative, string $destRelative): void
    {
        $zipPath = $this->file->safePath($zipRelative);
        $destPath = $this->file->safePath($destRelative);
        if (!is_file($zipPath)) {
            \Tavaan\Exception\Infrastructure\FileNotFound::raise('بسته یافت نشد — archive not found: ' . $zipRelative, ['zip' => $zipRelative]);
        }
        $this->file->ensureDirectory($destRelative);
        $zip = new \ZipArchive();
        if ($zip->open($zipPath) !== true || $zip->extractTo($destPath) !== true) {
            $zip->close();
            \Tavaan\Exception\Infrastructure\FileWrite::raise('شکست استخراج ZIP — zip extract failure: ' . $zipRelative, ['zip' => $zipRelative]);
        }
        $zip->close();
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.archive', version: '0.1.0', name: 'Archive', persianName: 'بسته', layer: 2, phase: 90, group: 'io', dependsOn: ['engine.file']);
    }
}
