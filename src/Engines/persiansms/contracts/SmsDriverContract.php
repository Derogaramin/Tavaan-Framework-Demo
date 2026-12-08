<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianSms;

/** قرارداد درایور پیامک ایرانی — انتزاع‌پذیر (≥۲ پیاده‌سازی). */
interface SmsDriverContract
{
    public function name(): string;

    public function send(SmsMessage $message): SmsResult;

    /** الگوی OTP (verify/lookup) — کاربرد اصلی پیامک ایرانی. */
    public function verifyCode(string $to, SmsTemplate $template): SmsResult;

    public function balance(): int;
}
