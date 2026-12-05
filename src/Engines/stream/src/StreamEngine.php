<?php

declare(strict_types=1);

namespace Tavaan\Engines\Stream;
use Tavaan\Engines\File\FileEngine;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۷ — Stream: جریان فایل (phase 60، io).
 *
 * باز کردن جریان در ریشهٔ مجاز موتور File؛ خواندن سطر/کل و نوشتن با استثنای نوع‌دار.
 * وابستگی: engine.file.
 */
final class StreamEngine extends AbstractEngine
{
    /** @var array<string, resource> */
    private array $handles = [];

    public function __construct(private readonly FileEngine $file)
    {
    }

    protected function doShutdown(): void
    {
        foreach (array_keys($this->handles) as $key) {
            $this->close($key);
        }
    }

    /** باز کردن جریان؛ حالت‌های r/r+/w/a. */
    public function open(string $key, string $relative, string $mode = 'r'): void
    {
        if (isset($this->handles[$key])) {
            $this->close($key);
        }
        $path = $this->file->safePath($relative);
        if ($mode !== 'r') {
            $this->file->ensureDirectory(dirname($relative)); // دایرکتوری مقصد برای حالت‌های نوشتن
        }
        if ($mode === 'r' && !is_file($path)) {
            \Tavaan\Exception\Infrastructure\FileNotFound::raise('فایل یافت نشد — file not found: ' . $relative, ['relative' => $relative]);
        }
        $h = fopen($path, $mode);
        if ($h === false) {
            \Tavaan\Exception\Infrastructure\FileWrite::raise('شکست باز کردن جریان — stream open failure: ' . $relative, ['relative' => $relative]);
        }
        $this->handles[$key] = $h;
    }

    public function readLine(string $key): ?string
    {
        $line = fgets($this->mustHandle($key));

        return $line === false ? null : $line;
    }

    public function readAll(string $key): string
    {
        $rest = stream_get_contents($this->mustHandle($key));

        return $rest === false ? '' : $rest;
    }

    public function write(string $key, string $data): void
    {
        if (fwrite($this->mustHandle($key), $data) === false) {
            \Tavaan\Exception\Infrastructure\FileWrite::raise('شکست نوشتن در جریان — stream write failure', ['key' => $key]);
        }
    }

    public function close(string $key): void
    {
        if (isset($this->handles[$key])) {
            fclose($this->handles[$key]);
            unset($this->handles[$key]);
        }
    }

    public function isOpen(string $key): bool
    {
        return isset($this->handles[$key]);
    }

    /** @return resource */
    private function mustHandle(string $key)
    {
        if (!isset($this->handles[$key])) {
            \Tavaan\Exception\Infrastructure\FileNotFound::raise('جریان باز نیست — stream not open: ' . $key, ['key' => $key]);
        }

        return $this->handles[$key];
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.stream', version: '0.1.0', name: 'Stream', persianName: 'جریان', layer: 1, phase: 60, group: 'io', dependsOn: ['engine.file']);
    }
}
