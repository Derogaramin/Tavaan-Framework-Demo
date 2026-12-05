<?php

declare(strict_types=1);

namespace Tavaan\Engines\Security;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۱۲۱ — Honeypot: تلهٔ بات (phase 375، security).
 *
 * فیلد مخفی؛ پر شدن آن = بات.
 * وابستگی: engine.request.
 */
final class HoneypotEngine extends AbstractEngine
{
    public const FIELD = 'website_url_confirm';

    /** آیا فیلد تله پر شده؟ (بots فیلدهای مخفی را پر می‌کنند) @param array<string, mixed> $input */
    public function isBot(array $input): bool
    {
        $value = $input[self::FIELD] ?? '';

        return is_string($value) && trim($value) !== '';
    }

    /** @return array<string, mixed> نام فیلد تله + پرچم */
    public function guard(array $input): array
    {
        $bot = $this->isBot($input);
        if ($bot) {
            \Tavaan\Exception\Access\PermissionDenied::raise('درخواست بات تشخیص داده شد — bot detected by honeypot', []);
        }

        return ['bot' => false];
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.honeypot', version: '0.1.0', name: 'Honeypot', persianName: 'تلهٔ بات', layer: 2, phase: 375, group: 'security', dependsOn: ['engine.request']);
    }
}
