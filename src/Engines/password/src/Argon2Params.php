<?php

declare(strict_types=1);

namespace Tavaan\Engines\Password;

/**
 * پارامترهای Argon2id — شیء مقدار تغییرناپذیر.
 *
 * پیش‌فرض‌های OWASP (2024): memoryCost=65536 KiB (64 MiB)، timeCost=4، threads=1.
 * قابل‌تنظیم توسط فریمورک/اجرا برای سخت‌افزار هدف.
 *
 * مرجع: OWASP Password Storage Cheat Sheet — Argon2id با m≥64 MiB، t≥3، p=1.
 */
final readonly class Argon2Params
{
    public function __construct(
        public int $memoryCost = 65536,
        public int $timeCost = 4,
        public int $threads = 1,
    ) {
    }

    /** @return array{memory_cost: int, time_cost: int, threads: int} */
    public function toArray(): array
    {
        return [
            'memory_cost' => $this->memoryCost,
            'time_cost' => $this->timeCost,
            'threads' => $this->threads,
        ];
    }
}
