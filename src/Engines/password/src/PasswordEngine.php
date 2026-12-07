<?php

declare(strict_types=1);

namespace Tavaan\Engines\Password;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۲۳ — Password: رمز عبور (phase 320، security).
 *
 * Argon2id با پارامترهای صریح OWASP (به‌جای BCRYPT). verify الگوریتم‌آگنوستیک
 * است (algo از هش خوانده می‌شود → هم‌زیستی با هش‌های BCRYPT قدیمی).
 * needsRehash برای مهاجرت شفافِ هش‌های قدیمی در ورود بعدی کاربر.
 *
 * **نکتهٔ حیاتی**: caller باید verify() را در RateLimit (موتور ۲۷، گروه ۶b)
 * + سیاست قفل‌حساب بپیچد. هیچ rate-limiting درون Password نیست (وابستگی صحیح).
 *
 * **سقف طول ورودی**: Argon2id برخلاف BCRYPT (۷۲ بایت) سقف ندارد؛ اگر مسیر
 * fallback به BCRYPT باقی نماند نیازی به clamp 72 نیست (در این پیاده‌سازی
 * fallback حذف شده — تنها Argon2id).
 *
 * وابستگی: هیچ (Password هرگز از Hashing استفاده نمی‌کرد؛ phantom dep حذف شد).
 */
final class PasswordEngine extends AbstractEngine
{
    public function __construct(
        private readonly Argon2Params $params = new Argon2Params(),
    ) {
    }

    /** درهم‌سازی رمز با Argon2id؛ ورودی خالی = Security\Password. */
    public function hash(string $plain): string
    {
        if ($plain === '') {
            \Tavaan\Exception\Security\Password::raise(
                'رمز عبور خالی مجاز نیست — password must not be empty',
                [],
            );
        }
        $hash = password_hash($plain, \PASSWORD_ARGON2ID, $this->params->toArray());
        if ($hash === false || $hash === '') {
            \Tavaan\Exception\Security\Password::raise(
                'شکست درهم‌سازی رمز — password hash failure',
                [],
            );
        }

        return $hash;
    }

    /** تأیید — الگوریتم‌آگنوستیک (Argon2id و BCRYPT قدیمی پشتیبانی می‌شود). */
    public function verify(string $plain, string $hash): bool
    {
        return password_verify($plain, $hash);
    }

    /** نیاز به درهم‌سازی مجدد (هش BCRYPT قدیمی → true = مهاجرت شفاف). */
    public function needsRehash(string $hash): bool
    {
        return password_needs_rehash($hash, \PASSWORD_ARGON2ID, $this->params->toArray());
    }

    /**
     * سنجش قدرت: حداقل ۱۰ نویسه، ≥۳ از ۴ کلاس {کوچک، بزرگ، رقم، نماد}.
     *
     * breach-list stub: هوک مستند شده برای اتصال به فهرست رمزهای درز‌شده در
     * گروه بعدی؛ این موتور فهرست واقعی ندارد. caller می‌تواند پس از isStrong
     * بررسی HaveIBeenPwned انجام دهد (در لایهٔ سرویس).
     */
    public function isStrong(string $plain): bool
    {
        if (strlen($plain) < 10) {
            return false;
        }
        $classes = 0;
        if (preg_match('/[a-z]/', $plain) === 1) {
            $classes++;
        }
        if (preg_match('/[A-Z]/', $plain) === 1) {
            $classes++;
        }
        if (preg_match('/\d/', $plain) === 1) {
            $classes++;
        }
        if (preg_match('/[^a-zA-Z0-9]/', $plain) === 1) {
            $classes++;
        }

        return $classes >= 3;
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.password', version: '0.1.0', name: 'Password', persianName: 'رمز عبور', layer: 2, phase: 320, group: 'security', dependsOn: []);
    }
}
