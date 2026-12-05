<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianSms;

/** درایور فراپیامک (شبیه‌سازی). */
final class FarapayamakDriver implements SmsDriverContract
{
    public function name(): string
    {
        return 'farapayamak';
    }

    public function send(string $to, string $message): bool
    {
        return $to !== '' && $message !== '';
    }

    public function balance(): int
    {
        return 500;
    }
}
