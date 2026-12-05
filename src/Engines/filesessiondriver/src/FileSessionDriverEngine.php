<?php

declare(strict_types=1);

namespace Tavaan\Engines\FileSessionDriver;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۳۲ — File Session Driver: راه‌انداز فایلی جلسه (phase 410، security).
 *
 * نوشتن/خواندن بار جلسه به‌صورت JSON در ریشهٔ امن؛ swappable = true.
 * وابستگی: engine.session، engine.file.
 */
final class FileSessionDriverEngine extends AbstractEngine
{
    public function __construct(
        private readonly \Tavaan\Engines\Session\SessionEngine $session,
        private readonly ?\Tavaan\Engines\File\FileEngine $file = null,
    ) {}

    /** ذخیرهٔ بار جلسهٔ جاری. @param array<string, mixed> $payload */
    public function save(array $payload): void
    {
        $this->mustFile()->write($this->relative($this->session->id()), json_encode($payload, JSON_UNESCAPED_UNICODE) ?: '{}');
    }

    /** @return array<string, mixed> */
    public function load(string $sessionId): array
    {
        $file = $this->mustFile();
        if (!$file->exists($this->relative($sessionId))) {
            \Tavaan\Exception\Infrastructure\FileNotFound::raise('جلسهٔ فایلی یافت نشد — file session not found: ' . $sessionId, ['session' => $sessionId]);
        }

        return json_decode($file->read($this->relative($sessionId)), true) ?: [];
    }

    public function forget(string $sessionId): void
    {
        $this->mustFile()->delete($this->relative($sessionId));
    }

    public function exists(string $sessionId): bool
    {
        return $this->mustFile()->exists($this->relative($sessionId));
    }

    private function relative(string $sessionId): string
    {
        return 'sessions/' . preg_replace('/[^a-f0-9]/', '', $sessionId) . '.json';
    }

    private function mustFile(): \Tavaan\Engines\File\FileEngine
    {
        if ($this->file === null) {
            \Tavaan\Exception\Infrastructure\FileNotFound::raise('موتور فایل برای راه‌انداز جلسه تعیین نشده — file engine missing', []);
        }

        return $this->file;
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.session.file-driver', version: '0.1.0', name: 'File Session Driver', persianName: 'راه‌انداز جلسهٔ فایلی', layer: 2, phase: 410, group: 'security', dependsOn: ['engine.session']);
    }
}
