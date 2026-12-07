<?php

declare(strict_types=1);

namespace Tavaan\Engines\Auth;

use Tavaan\Engines\Password\PasswordEngine;
use Tavaan\Engines\RateLimit\RateLimitEngine;
use Tavaan\Engines\Session\SessionEngine;

/**
 * کارخانهٔ موتور احراز هویت.
 *
 * وابستگی‌ها تزریق می‌شوند: PasswordEngine (Argon2id)، SessionEngine (نشست)，
 * RateLimitEngine (قفل‌حساب) و LockoutPolicy (سیاست قفل + هش ساختگی برای
 * برابرسازی زمان). هیچ‌سازی بدون آرگومان مجاز نیست (رفع متادیفکت کارخانهٔ صفرآرگومان).
 */
final class AuthEngineFactory
{
    public static function create(
        PasswordEngine $password,
        SessionEngine $session,
        RateLimitEngine $rateLimit,
        LockoutPolicy $policy = new LockoutPolicy(),
    ): AuthEngine {
        return new AuthEngine($password, $session, $rateLimit, $policy);
    }
}
