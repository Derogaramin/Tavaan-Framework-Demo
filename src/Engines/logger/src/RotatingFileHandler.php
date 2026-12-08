<?php

declare(strict_types=1);

namespace Tavaan\Engines\Logger;

use Tavaan\Engines\File\FileEngine;
use Tavaan\Engines\Logger\Exceptions\LoggerEngineException;

/**
 * هندلر فایلِ چرخشی — سینک فایل با چرخش بر اساس اندازه (موتور ۳۳).
 *
 * مسیر نسبی از FileEngine.safePath() حل می‌شود (PathGuard: خروج از ریشه =
 * PathTraversal). چرخش: وقتی فایل جاری از maxSize بزرگ‌تر شد، فایل‌های قدیمی
 * شیفت می‌شوند (.N-1 → .N، قدیمی‌ترین حذف) و فایل جاری به .1 تبدیل می‌شود.
 * دسترسی فایل 0600 (مالک-only) برای جلوگیری از نشت لاگ حساس.
 */
final class RotatingFileHandler implements LogHandlerContract
{
    private const DEFAULT_MAX_BYTES = 10 * 1024 * 1024; // 10 MB
    private const DEFAULT_KEEP = 5;

    /**
     * @param int<1, 1024> $maxFiles تعداد فایل‌های چرخش نگه‌داشته‌شده
     */
    public function __construct(
        private readonly FileEngine $file,
        private readonly string $relative = 'logs/tavaan.log',
        private readonly int $maxBytes = self::DEFAULT_MAX_BYTES,
        private readonly int $maxFiles = self::DEFAULT_KEEP,
    ) {}

    public function handle(LogEntry $entry): void
    {
        $absolute = $this->file->safePath($this->relative);
        if (is_file($absolute) && filesize($absolute) >= $this->maxBytes) {
            $this->rotate($absolute);
        }
        $this->file->append($this->relative, $entry->line());
        @chmod($absolute, 0600);
    }

    /** شیفت فایل‌های چرخش: .N-1 → .N (قدیمی‌ترین حذف)، جاری → .1. */
    private function rotate(string $absolute): void
    {
        $keep = $this->maxFiles;
        for ($i = $keep; $i >= 1; $i--) {
            $src = $absolute . '.' . $i;
            if ($i === $keep && is_file($src)) {
                @unlink($src);
                continue;
            }
            $dst = $absolute . '.' . ($i + 1);
            if (is_file($src) && !@rename($src, $dst)) {
                LoggerEngineException::raise(
                    'شکست چرخش لاگ — log rotation failure: ' . basename($src),
                    ['file' => basename($src)],
                );
            }
        }
        if (is_file($absolute) && !@rename($absolute, $absolute . '.1')) {
            LoggerEngineException::raise(
                'شکست چرخش لاگ — log rotation failure: ' . basename($absolute),
                ['file' => basename($absolute)],
            );
        }
    }
}
