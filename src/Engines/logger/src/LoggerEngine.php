<?php

declare(strict_types=1);

namespace Tavaan\Engines\Logger;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\AuditTrail\Redactor;
use Tavaan\Engines\Clock\ClockEngine;
use Tavaan\Engines\File\FileEngine;
use Tavaan\Engines\Logger\Exceptions\LoggerEngineException;

/**
 * موتور ۳۳ — Logger: ثبت رویداد سطح‌بندی‌شده PSR-3 (phase 450، observability).
 *
 * گروه ۹ رفع ۲ CRITICAL:
 *  - **رداکت**: Redactor (همان AuditTrail) پیش از ساخت رکورد به context اعمال
 *    می‌شود تا password/api_token هرگز به صورت متن‌باز در فایل/حافظه بنشیند.
 *  - **تزریق لاگ**: کنترل‌چارها (\r \n \t \0 و سایر 0x00-0x1F) در message
 *    پاک می‌شوند تا خطوط جعل‌نشده در فایل لاگ نوشته نشوند.
 *
 * وابستگی‌ها: engine.file (سینک فایل PathGuard)، engine.clock (مهر زمان قطعی).
 * هر دو اختیاری‌اند: بدون FileEngine فقط درون‌حافظه‌ای؛ بدون Clock از now محلی.
 * هندلرهای قابل‌تعویض (LogHandlerContract) برای چندسینک (file+stderr+...).
 */
final class LoggerEngine extends AbstractEngine
{
    /** @var list<LogEntry> رکوردهای درون‌حافظه‌ای (FIFO با سقف) */
    private array $entries = [];
    private const CAP = 10000;

    private string $minLevel = LogLevel::DEBUG;
    private ?RotatingFileHandler $fileHandler = null;

    /**
     * @param list<LogHandlerContract> $handlers
     */
    public function __construct(
        private readonly ?ClockEngine $clock = null,
        private readonly ?FileEngine $file = null,
        private readonly ?Redactor $redactor = null,
        private readonly array $handlers = [],
        private readonly string $logPath = 'logs/tavaan.log',
    ) {}

    public function useMinLevel(string $level): void
    {
        LogLevel::weight($level); // اعتبارسنجی → استثنا اگر نامعتبر
        $this->minLevel = $level;
    }

    /** ثبت در سطح دلخواه PSR-3؛ زیر آستانه رد، نامعتبر → استثنا. */
    public function log(string $level, string $message, array $context = []): void
    {
        if (LogLevel::weight($level) > LogLevel::weight($this->minLevel)) {
            return;
        }
        $entry = new LogEntry(
            level: $level,
            message: $message,
            sanitizedMessage: $this->sanitize($message),
            context: $this->redact($context),
            at: $this->timestamp(),
        );
        $this->store($entry);
        $this->dispatch($entry);
    }

    public function emergency(string $message, array $context = []): void
    {
        $this->log(LogLevel::EMERGENCY, $message, $context);
    }

    public function alert(string $message, array $context = []): void
    {
        $this->log(LogLevel::ALERT, $message, $context);
    }

    public function critical(string $message, array $context = []): void
    {
        $this->log(LogLevel::CRITICAL, $message, $context);
    }

    public function error(string $message, array $context = []): void
    {
        $this->log(LogLevel::ERROR, $message, $context);
    }

    public function warning(string $message, array $context = []): void
    {
        $this->log(LogLevel::WARNING, $message, $context);
    }

    public function notice(string $message, array $context = []): void
    {
        $this->log(LogLevel::NOTICE, $message, $context);
    }

    public function info(string $message, array $context = []): void
    {
        $this->log(LogLevel::INFO, $message, $context);
    }

    public function debug(string $message, array $context = []): void
    {
        $this->log(LogLevel::DEBUG, $message, $context);
    }

    public function count(): int
    {
        return count($this->entries);
    }

    public function countByLevel(string $level): int
    {
        $n = 0;
        foreach ($this->entries as $e) {
            if ($e->level === $level) {
                $n++;
            }
        }

        return $n;
    }

    /** @return list<LogEntry> */
    public function entries(): array
    {
        return $this->entries;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.logger',
            version: '0.1.0',
            name: 'Logger',
            persianName: 'ثبت‌کننده',
            layer: 1,
            phase: 450,
            group: 'observability',
            dependsOn: ['engine.file', 'engine.clock'],
        );
    }

    /** رداکت context با Redactor (اگر تزریق‌شده) — پیش از ساخت رکورد. @param array<string, mixed> $context @return array<string, mixed> */
    private function redact(array $context): array
    {
        return $this->redactor !== null ? $this->redactor->redact($context) : $context;
    }

    /** پاکسازی کنترل‌چارها در message برای پرهیز از تزریق خط. */
    private function sanitize(string $message): string
    {
        $escaped = str_replace(["\r", "\n", "\t", "\0"], ['\\r', '\\n', '\\t', '\\0'], $message);

        return preg_replace('/[\x00-\x1F\x7F]/', '?', $escaped) ?? $escaped;
    }

    /** مهر زمان ISO-8601 از ClockEngine (قطعی) یا now محلی. */
    private function timestamp(): string
    {
        return $this->clock !== null ? $this->clock->nowUtc()->format('c') : date('c');
    }

    /** ذخیره درون‌حافظه‌ای با سقف FIFO. */
    private function store(LogEntry $entry): void
    {
        $this->entries[] = $entry;
        if (count($this->entries) > self::CAP) {
            array_shift($this->entries);
        }
    }

    /** توزیع به هندلرهای تزریق‌شده + سینک فایل چرخشی (اگر FileEngine تزریق‌شده). */
    private function dispatch(LogEntry $entry): void
    {
        foreach ($this->handlers as $handler) {
            $handler->handle($entry);
        }
        if ($this->file !== null) {
            $this->fileHandler()->handle($entry);
        }
    }

    /** هندلر فایل چرخشی تنبل (یک‌بار از FileEngine + logPath ساخته می‌شود). */
    private function fileHandler(): RotatingFileHandler
    {
        return $this->fileHandler ??= new RotatingFileHandler($this->file, $this->logPath);
    }
}
