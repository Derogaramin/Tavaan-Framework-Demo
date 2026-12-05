<?php

declare(strict_types=1);

namespace Tavaan\Engines\Utility;

use Tavaan\Contracts\EngineContract;
use Tavaan\Contracts\LifecycleContract;
use Tavaan\Contracts\Manifest;

/**
 * موتور 52 — String: رشته (group utility، phase 150).
 *
 * جزء تک‌وظیفهٔ کاربردی هستهٔ گام ۲؛ چرخهٔ عمر قطعی register → boot → shutdown.
 * مرجع مانیفست: مانیفست بسط‌یافتهٔ رسمی در Tavaan-Docs.
 */
final class StringEngine implements EngineContract
{
    private string $state = LifecycleContract::STATE_NEW;

    public function register(): void
    {
        $this->state = LifecycleContract::STATE_REGISTERED;
    }

    public function boot(): void
    {
        $this->state = LifecycleContract::STATE_BOOTED;
    }

    public function shutdown(): void
    {
        $this->state = LifecycleContract::STATE_SHUTDOWN;
    }

    public function state(): string
    {
        return $this->state;
    }

    public function isHealthy(): bool
    {
        return $this->state === LifecycleContract::STATE_BOOTED;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.string',
            version: '0.1.0',
            name: 'String',
            persianName: 'رشته',
            contract: 'EngineContract',
            layer: 0,
            phase: 150,
            group: 'utility',
            dependsOn: [],
        );
    }

    // ==== منطق کاربردی رشته (mb-safe، فارسی‌محور) ====

    public static function startsWith(string $haystack, string $needle): bool
    {
        return $needle !== '' && str_starts_with($haystack, $needle);
    }

    public static function endsWith(string $haystack, string $needle): bool
    {
        return $needle !== '' && str_ends_with($haystack, $needle);
    }

    public static function contains(string $haystack, string $needle): bool
    {
        return $needle !== '' && str_contains($haystack, $needle);
    }

    public static function truncate(string $text, int $length, string $suffix = '…'): string
    {
        return mb_strlen($text) <= $length ? $text : mb_substr($text, 0, $length) . $suffix;
    }

    public static function slug(string $text): string
    {
        $normalized = trim(mb_strtolower($text));
        $normalized = (string) preg_replace('/[^\p{L}\p{N}]+/u', '-', $normalized);

        return trim($normalized, '-');
    }

    /** تبدیل ارقام انگلیسی به فارسی. */
    public static function toPersianDigits(string $text): string
    {
        return strtr($text, ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹']);
    }

    /** تبدیل ارقام فارسی/عربی به انگلیسی. */
    public static function toEnglishDigits(string $text): string
    {
        return strtr($text, ['۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9', '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);
    }
}
