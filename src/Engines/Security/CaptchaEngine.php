<?php

declare(strict_types=1);

namespace Tavaan\Engines\Security;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۲۸ — Captcha: کپچای ریاضی (phase 370، security).
 *
 * پرسش جمع/تفریق با پاسخ درهم‌شده در توکن؛ تأیید زمان-ثابت.
 * وابستگی: engine.request.
 */
final class CaptchaEngine extends AbstractEngine
{
    public function __construct(private readonly \Tavaan\Engines\Security\HashingEngine $hashing)
    {
    }

    /** @return array{question:string, token:string} */
    public function generate(): array
    {
        $a = random_int(2, 9);
        $b = random_int(2, 9);
        $token = $this->hashing->hmac((string) ($a + $b), 'tavaan-captcha');

        return ['question' => $a . ' + ' . $b . ' = ?', 'token' => $token];
    }

    /** تأیید پاسخ؛ ناموفق = استثنای Captcha. */
    public function verify(string $token, string $answer): void
    {
        $expected = $this->hashing->hmac(trim($answer), 'tavaan-captcha');
        if (!$this->hashing->safeCompare($token, $expected)) {
            \Tavaan\Exception\Security\Captcha::raise('پاسخ کپچا نادرست است — captcha answer incorrect', []);
        }
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.captcha', version: '0.1.0', name: 'Captcha', persianName: 'کپچا', layer: 2, phase: 370, group: 'security', dependsOn: ['engine.request']);
    }
}
