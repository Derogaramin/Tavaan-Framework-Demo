<?php

declare(strict_types=1);

namespace Tavaan\Engines\Auth;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Password\PasswordEngine;
use Tavaan\Engines\RateLimit\RateLimitEngine;
use Tavaan\Engines\Session\SessionEngine;

/**
 * موتور ۲۴ — Auth: احراز هویت (phase 330، security).
 *
 * attempt با درهم‌سازی رمز عبور + قفل‌حساب (RateLimit gate اول) + برابرسازی
 * زمان (dummy Argon2id برای کاربر ناموجود → بستن enumeration oracle) +
 * بازتولید شناسهٔ جلسه روی ورود موفق (ضد session fixation). خروج با
 * regenerate شناسه → ابطال شناسهٔ پیشین.
 *
 * وابستگی: engine.password، engine.session، engine.rate-limit.
 */
final class AuthEngine extends AbstractEngine
{
    public const SESSION_KEY = '_auth_user';

    /** @var array<string, array{hash:string, locked:bool}> */
    private array $credentials = [];

    public function __construct(
        private readonly PasswordEngine $password,
        private readonly SessionEngine $session,
        private readonly RateLimitEngine $rateLimit,
        private readonly LockoutPolicy $policy = new LockoutPolicy(),
    ) {}

    /** ثبت اعتبارنامه (رمز درهم‌شده می‌شود). */
    public function addCredential(string $username, string $plain): void
    {
        $this->credentials[$username] = ['hash' => $this->password->hash($plain), 'locked' => false];
    }

    /**
     * ثبت مستقیم هش موجود (مهاجرت هش‌های قدیمی — BCRYPT→Argon2id در ورود بعدی).
     * برای کاربرانی که هش آن‌ها از منبع بیرونی بارگذاری می‌شود.
     */
    public function addStoredCredential(string $username, string $hash, bool $locked = false): void
    {
        $this->credentials[$username] = ['hash' => $hash, 'locked' => $locked];
    }

    public function lock(string $username): void
    {
        if (isset($this->credentials[$username])) {
            $this->credentials[$username]['locked'] = true;
        }
    }

    public function unlock(string $username): void
    {
        if (isset($this->credentials[$username])) {
            $this->credentials[$username]['locked'] = false;
        }
    }

    /**
     * تلاش ورود؛ موفق = ورود به جلسه (با بازتولید شناسه)، ناموفق = استثنای نوع‌دار.
     *
     * ترتیب امنیتی:
     * ۱) قفل‌حساب از RateLimit اول — بدون کار رمز اگر حساب قفل است (تtiming deny).
     * ۲) برابرسازی زمان: همواره password_verify اجرا می‌شود (کاربر ناموجود → هش ساختگی).
     * ۳) رد اعتبار → InvalidCredentials (بدون نشت وجود نام‌کاربری).
     * ۴) قفل دستی مدیر → AccountLocked (بررسی ثانویه).
     * ۵) موفق → پاک‌سازی RateLimit + regenerate + set + needsRehash.
     */
    public function attempt(string $username, string $plain): void
    {
        $rlKey = 'login:' . $username;
        $gate = $this->rateLimit->attempt($rlKey, $this->policy->maxAttempts, $this->policy->windowSeconds);
        if (!$gate['allowed']) {
            \Tavaan\Exception\Access\AccountLocked::raise(
                'حساب قفل است — account locked: ' . $username . ' (تلاش بعدی پس از ' . $gate['retryAfter'] . ' ثانیه)',
                ['username' => $username, 'retryAfter' => $gate['retryAfter']],
            );
        }

        $record = $this->credentials[$username] ?? null;
        $hashToVerify = $record !== null ? $record['hash'] : $this->policy->dummyHash;
        $ok = $this->password->verify($plain, $hashToVerify);

        if ($record === null || !$ok) {
            \Tavaan\Exception\Access\InvalidCredentials::raise(
                'اعتبارنامه نامعتبر — invalid credentials',
                ['username' => $username],
            );
        }
        if ($record['locked']) {
            \Tavaan\Exception\Access\AccountLocked::raise(
                'حساب قفل است (مدیر) — account locked by admin: ' . $username,
                ['username' => $username, 'retryAfter' => $this->policy->lockoutSeconds],
            );
        }

        $this->onSuccess($rlKey, $username, $plain, $record['hash']);
    }

    /** موفقیت: پاک‌سازی قفل، بازتولید شناسه، نشست، و مهاجرت هش در صورت نیاز. */
    private function onSuccess(string $rlKey, string $username, string $plain, string $hash): void
    {
        $this->rateLimit->clear($rlKey);
        $this->session->regenerate();
        $this->session->set(self::SESSION_KEY, $username);
        if ($this->password->needsRehash($hash)) {
            // مهاجرت شفاف: هش قدیمی BCRYPT → Argon2id در ورود موفق بعدی.
            // در پیاده‌سازی تولیدی، هش جدید در انبار کاربران بازنوشته می‌شود؛
            // اینجا حافظهٔ درون‌موتوری به‌روز می‌شود تا needsRehash دیگر true نباشد.
            $this->credentials[$username]['hash'] = $this->password->hash($plain);
        }
    }

    /** خروج: بازتولید شناسه (ابطال شناسهٔ پیشین) سپس حذف کلید کاربر. */
    public function logout(): void
    {
        $this->session->regenerate();
        $this->session->remove(self::SESSION_KEY);
    }

    public function user(): ?string
    {
        $user = $this->session->get(self::SESSION_KEY);

        return is_string($user) ? $user : null;
    }

    /** نام مستعار برای user() (سازگاری با قراردادهای id-aware). */
    public function id(): ?string
    {
        return $this->user();
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.auth',
            version: '0.1.0',
            name: 'Auth',
            persianName: 'احراز هویت',
            layer: 2,
            phase: 330,
            group: 'security',
            dependsOn: ['engine.password', 'engine.session', 'engine.rate-limit'],
        );
    }
}
