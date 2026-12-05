<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianSms;

/** قرارداد درایور پیامک ایرانی — انتزاع‌پذیر (≥۲ پیاده‌سازی). */
interface SmsDriverContract
{
    public function name(): string;

    public function send(string $to, string $message): bool;

    public function balance(): int;
}
