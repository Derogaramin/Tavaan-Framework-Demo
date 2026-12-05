<?php

declare(strict_types=1);

namespace Tavaan\Engines\Observability;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۳۳ — Logger: ثبت رویداد سطح‌بندی‌شده (phase 450، observability).
 *
 * سطح‌های debug/info/warning/error با حافظه + سینک فایل اختیاری.
 * وابستگی: engine.file (اختیاری برای سینک فایل).
 */
final class LoggerEngine extends AbstractEngine
{
    public const LEVELS = ['debug' => 0, 'info' => 1, 'warning' => 2, 'error' => 3];

    /** @var list<array{level:string, message:string, context:array<string, mixed>, at:string}> */
    private array $entries = [];
    private string $minLevel = 'debug';
    private ?\Tavaan\Engines\Io\FileEngine $file = null;

    public function __construct(?\Tavaan\Engines\Io\FileEngine $file = null)
    {
        $this->file = $file;
    }

    public function useMinLevel(string $level): void
    {
        if (!isset(self::LEVELS[$level])) {
            \Tavaan\Exception\Infrastructure\FileWrite::raise('سطح ثبت نامعتبر — invalid log level: ' . $level, ['level' => $level]);
        }
        $this->minLevel = $level;
    }

    public function log(string $level, string $message, array $context = []): void
    {
        if (!isset(self::LEVELS[$level])) {
            \Tavaan\Exception\Infrastructure\FileWrite::raise('سطح ثبت نامعتبر — invalid log level: ' . $level, ['level' => $level]);
        }
        if (self::LEVELS[$level] < self::LEVELS[$this->minLevel]) {
            return;
        }
        $entry = ['level' => $level, 'message' => $message, 'context' => $context, 'at' => date('c')];
        $this->entries[] = $entry;
        if ($this->file !== null) {
            $line = json_encode($entry, JSON_UNESCAPED_UNICODE) ?: '';
            $this->file->append('logs/tavaan.log', $line . "\n");
        }
    }

    public function debug(string $message, array $context = []): void
    {
        $this->log('debug', $message, $context);
    }

    public function info(string $message, array $context = []): void
    {
        $this->log('info', $message, $context);
    }

    public function warning(string $message, array $context = []): void
    {
        $this->log('warning', $message, $context);
    }

    public function error(string $message, array $context = []): void
    {
        $this->log('error', $message, $context);
    }

    public function count(): int
    {
        return count($this->entries);
    }

    public function countByLevel(string $level): int
    {
        return count(array_filter($this->entries, static fn (array $e): bool => $e['level'] === $level));
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.logger', version: '0.1.0', name: 'Logger', persianName: 'ثبت‌کننده', layer: 1, phase: 450, group: 'observability', dependsOn: ['engine.file']);
    }
}
