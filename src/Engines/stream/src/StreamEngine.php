<?php

declare(strict_types=1);

namespace Tavaan\Engines\Stream;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\File\FileEngine;
use Tavaan\Engines\Stream\Exceptions\StreamEngineException;

/**
 * موتور ۷ — Stream: جریان فایل (phase 60، io).
 *
 * مهارها: اعتبارسنجی حالتِ fopen در برابر فهرست مجاز، چرخهٔ منابع در
 * try/finally، و استثنای نوع‌دار StreamEngineException به‌جای FileWrite/FileNotFound.
 * وابستگی: engine.file.
 */
final class StreamEngine extends AbstractEngine
{
    /** @var list<string> */
    private const array ALLOWED_MODES = ['r', 'r+', 'w', 'w+', 'a', 'a+', 'x', 'x+', 'c', 'c+'];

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

    /** باز کردن جریان؛ حالت باید در فهرست مجاز باشد. */
    public function open(string $key, string $relative, string $mode = 'r'): void
    {
        if (!in_array($mode, self::ALLOWED_MODES, true)) {
            StreamEngineException::raise('حالت جریان نامجاز — invalid stream mode: ' . $mode, ['mode' => $mode]);
        }
        if (isset($this->handles[$key])) {
            $this->close($key);
        }
        $path = $this->file->safePath($relative);
        if ($mode !== 'r' && !str_starts_with($mode, 'r')) {
            $this->file->ensureDirectory(dirname($relative));
        }
        if (($mode === 'r' || str_starts_with($mode, 'r')) && !is_file($path)) {
            StreamEngineException::raise('فایل یافت نشد — stream file not found: ' . $relative, ['relative' => $relative]);
        }
        $h = @fopen($path, $mode);
        if ($h === false) {
            StreamEngineException::raise('شکست باز کردن جریان — stream open failure: ' . $relative, ['relative' => $relative]);
        }
        $this->handles[$key] = $h;
    }

    public function readLine(string $key): ?string
    {
        $h = $this->mustHandle($key);
        $line = fgets($h);

        return $line === false ? null : $line;
    }

    public function readAll(string $key): string
    {
        $h = $this->mustHandle($key);
        $rest = stream_get_contents($h);

        return $rest === false ? '' : $rest;
    }

    public function write(string $key, string $data): void
    {
        $h = $this->mustHandle($key);
        if (fwrite($h, $data) === false) {
            StreamEngineException::raise('شکست نوشتن در جریان — stream write failure', ['key' => $key]);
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
        if (!isset($this->handles[$key]) || !is_resource($this->handles[$key])) {
            StreamEngineException::raise('جریان باز نیست — stream not open: ' . $key, ['key' => $key]);
        }

        return $this->handles[$key];
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.stream',
            version: '0.1.0',
            name: 'Stream',
            persianName: 'جریان',
            contract: 'EngineContract',
            layer: 1,
            phase: 60,
            group: 'io',
            dependsOn: ['engine.file'],
        );
    }
}
