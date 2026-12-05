<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianSms;

/** درایور کاوه‌نگار (شبیه‌سازی). */
final class KavenegarDriver implements SmsDriverContract
{
    public function name(): string
    {
        return 'kavenegar';
    }

    public function send(string $to, string $message): bool
    {
        return $to !== '' && $message !== '';
    }

    public function balance(): int
    {
        return 1000;
    }
}
