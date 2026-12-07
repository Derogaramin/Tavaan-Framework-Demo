<?php

declare(strict_types=1);

namespace Tavaan\Engines\Captcha;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Clock\ClockEngine;
use Tavaan\Engines\Hashing\HashingEngine;

/**
 * موتور ۲۸ — Captcha: کپچای ریاضی (phase 370، security).
 *
 * پرسش جمع/تفریق با پاسخ درهم‌شده در توکن. توکن شامل nonce (۱۶ بایت) + انقضا
 * (۴ بایت big-endian) + HMAC-SHA256 با کلید سرور تزریق‌شده است. تأیید زمان-ثابت
 * (hash_equals) + رد توکن منقضی‌شده.
 *
 * **مقرض‌های امنیتی**:
 * - کلید سرور هرگز هاردکد نیست؛ توسط ظرف از Secret/Config تزریق می‌شود.
 * - nonce → توکن دو چالش متفاوت است (حتی با پاسخ یکسان).
 * - انقضا ۵ دقیقه؛ تأیید پس از انقضا رد می‌شود.
 *
 * **محدودیت شناخته‌شده**: ۶a بازپخشِ درونِ پنجرهٔ انقضا را می‌پذیرد (single-use
 * نیست). ۶b Session می‌تواند با فراخوانی consume($nonce) چالش را علامت‌گذاری کند
 * تا single-use واقعی پیاده شود؛ این هوک در ۶a no-op است.
 *
 * وابستگی: engine.hashing (HMAC) + engine.clock (تأیید انقضا با nowUtc).
 */
final class CaptchaEngine extends AbstractEngine
{
    private const NONCE_LEN = 16;
    private const EXPIRY_LEN = 4;
    private const MAC_LEN = 32;
    /** حداقل طول بار رمزگشایی‌شده: nonce + expiry + mac = ۵۲ بایت. */
    private const MIN_TOKEN_LEN = self::NONCE_LEN + self::EXPIRY_LEN + self::MAC_LEN;
    private const DEFAULT_TTL = 300;

    public function __construct(
        private readonly HashingEngine $hashing,
        private readonly ClockEngine $clock,
        private readonly string $serverSecret,
        private readonly int $ttlSeconds = self::DEFAULT_TTL,
        private readonly int $maxOperand = 9,
    ) {
        if ($this->serverSecret === '') {
            \Tavaan\Exception\Security\Captcha::raise(
                'کلید سرور کپچا خالی است — captcha server secret must not be empty',
                [],
            );
        }
    }

    /** ساخت چالش تازه → CaptchaChallenge. */
    public function generate(): CaptchaChallenge
    {
        $a = random_int(2, $this->maxOperand);
        $b = random_int(2, $this->maxOperand);
        $answer = (string) ($a + $b);
        $nonce = random_bytes(self::NONCE_LEN);
        $expiresAt = $this->clock->nowUtc()->getTimestamp() + $this->ttlSeconds;
        $token = $this->mintToken($answer, $nonce, $expiresAt);

        return new CaptchaChallenge(
            question: $a . ' + ' . $b . ' = ?',
            token: $token,
            nonce: bin2hex($nonce),
            expiresAt: $expiresAt,
        );
    }

    /**
     * تأیید پاسخ؛ ناموفق = Security\Captcha.
     *
     * تجزیه nonce/expiry/mac از توکن؛ رد انقضا؛ محاسبهٔ HMAC مورد انتظار با
     * کلید سرور و مقایسهٔ زمان-ثابت.
     */
    public function verify(string $token, string $answer): void
    {
        $raw = base64_decode($token, true);
        if ($raw === false || strlen($raw) < self::MIN_TOKEN_LEN) {
            \Tavaan\Exception\Security\Captcha::raise(
                'توکن کپچا نامعتبر — invalid captcha token',
                [],
            );
        }
        $nonce = substr($raw, 0, self::NONCE_LEN);
        $expiryBytes = substr($raw, self::NONCE_LEN, self::EXPIRY_LEN);
        $mac = substr($raw, self::NONCE_LEN + self::EXPIRY_LEN, self::MAC_LEN);
        $expiry = unpack('N', $expiryBytes)[1] ?? 0;

        if ($this->clock->nowUtc()->getTimestamp() > $expiry) {
            \Tavaan\Exception\Security\Captcha::raise(
                'توکن کپچا منقضی شده — captcha token expired',
                [],
            );
        }
        $expected = $this->mac(trim($answer), $nonce, $expiryBytes);
        if (!hash_equals($expected, $mac)) {
            \Tavaan\Exception\Security\Captcha::raise(
                'پاسخ کپچا نادرست است — captcha answer incorrect',
                [],
            );
        }
    }

    /**
     * هوک consume برای single-use واقعی — در ۶a no-op.
     *
     * ۶b Session می‌تواند این متد را فراخوانی کند تا nonce را به‌عنوان مصرف‌شده
     * علامت‌گذاری کند و بازپخش را حتی درون پنجرهٔ انقضا رد کند. ۶a این تجارت را
     * می‌پذیرد: بازپخشِ درونِ انقضا مجاز است.
     */
    public function consume(string $nonce): void
    {
        // no-op: 6b Session integration hook.
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.captcha', version: '0.1.0', name: 'Captcha', persianName: 'کپچا', layer: 2, phase: 370, group: 'security', dependsOn: ['engine.hashing', 'engine.clock']);
    }

    /** ضرب توکن: base64(nonce . expiryBytes . HMAC(answer:nonce:expiryBytes)). */
    private function mintToken(string $answer, string $nonce, int $expiresAt): string
    {
        $expiryBytes = pack('N', $expiresAt);
        $mac = $this->mac($answer, $nonce, $expiryBytes);

        return base64_encode($nonce . $expiryBytes . $mac);
    }

    /** HMAC-SHA256(answer . ':' . nonce . ':' . expiryBytes, serverSecret) خام. */
    private function mac(string $answer, string $nonce, string $expiryBytes): string
    {
        return hash_hmac(
            'sha256',
            $answer . ':' . $nonce . ':' . $expiryBytes,
            $this->serverSecret,
            true,
        );
    }
}
