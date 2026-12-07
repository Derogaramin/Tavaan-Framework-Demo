<?php

declare(strict_types=1);

namespace Tavaan\Engines\Captcha;

/**
 * شیء مقدار چالش کپچا — تغییرناپذیر.
 *
 * question: پرسش نمایشی کاربر (مثلاً «7 + 3 = ?»).
 * token: بار امضاشده base64(nonce . expiry . HMAC) برای تأیید سمت سرور.
 * nonce: شناسهٔ یکتای چالش (هگز ۳۲ نویسه از ۱۶ بایت) — برای consume() در ۶b.
 * expiresAt: مهر زمانی انقضای Unix (UTC، ثانیه).
 */
final readonly class CaptchaChallenge
{
    public function __construct(
        public string $question,
        public string $token,
        public string $nonce,
        public int $expiresAt,
    ) {
    }
}
