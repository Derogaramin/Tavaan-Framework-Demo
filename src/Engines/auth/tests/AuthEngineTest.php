<?php

declare(strict_types=1);

use Tavaan\Engines\Auth\AuthEngine;
use Tavaan\Engines\Auth\AuthEngineFactory;
use Tavaan\Engines\Auth\LockoutPolicy;
use Tavaan\Engines\CacheEngine;
use Tavaan\Engines\Password\PasswordEngine;
use Tavaan\Engines\RateLimit\RateLimitEngine;
use Tavaan\Engines\Session\SessionConfig;
use Tavaan\Engines\Session\SessionEngine;
use Tavaan\Exception\Access\AccountLocked;
use Tavaan\Exception\Access\InvalidCredentials;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور Auth (موتور ۲۴، گروه ۶b).
 *
 * پوشش HIGH (cross-group A): قفل‌حساب از RateLimit اول (lockout gate)؛ برابرسازی
 * زمان با هش ساختگی Argon2id (بستن enumeration oracle)؛ بازتولید شناسه روی ورود
 * موفق (ضد fixation)؛ ابطال شناسه روی خروج؛ مهاجرت شفاف BCRYPT→Argon2id.
 * پوشش متادیفکت: کارخانه بدون TypeError سازنده می‌سازد (۹ کارخانهٔ صفرآرگومان).
 */

return static function (TestRunner $t): void {
    $mkDeps = function (?LockoutPolicy $policy = null): array {
        $cache = new CacheEngine();
        $password = new PasswordEngine();
        $session = new SessionEngine($cache, new SessionConfig());
        $session->start();
        $rateLimit = new RateLimitEngine($cache);

        return [$password, $session, $rateLimit, $policy ?? new LockoutPolicy()];
    };

    // متادیفکت: کارخانه بدون TypeError سازنده می‌سازد (قبلاً new AuthEngine() صفرآرگومان)
    $t->run('Auth factory با تزریق وابستگی‌ها بدون TypeError سازنده می‌سازد', function () use ($t, $mkDeps): void {
        [$password, $session, $rateLimit, $policy] = $mkDeps();
        $e = AuthEngineFactory::create($password, $session, $rateLimit, $policy);
        $t->assertInstanceOf(AuthEngine::class, $e);
        $t->assertTrue($e->manifest()->id !== '', 'مانیفست باید قابل خواندن باشد');
    });

    // HIGH: قفل‌حساب از RateLimit اول — پس از maxAttempts تلاش ناموفق، حساب قفل.
    $t->run('Auth قفل‌حساب پس از maxAttempts → AccountLocked با retryAfter', function () use ($t, $mkDeps): void {
        [$password, $session, $rateLimit, $policy] = $mkDeps(new LockoutPolicy(maxAttempts: 3, windowSeconds: 60));
        $auth = new AuthEngine($password, $session, $rateLimit, $policy);
        $auth->addCredential('amir', 'Secret1234');

        // ۳ تلاش ناموفق → InvalidCredentials (قفل هنوز باز)
        for ($i = 0; $i < 3; $i++) {
            $t->expectException(InvalidCredentials::class, static function () use ($auth): void {
                $auth->attempt('amir', 'wrong-pass');
            }, 'تلاش ناموفق باید InvalidCredentials بدهد (نه نشت وجود کاربر)');
        }
        // تلاش ۴م → AccountLocked (RateLimit gate از ۳ گذشت)
        $ex = $t->expectException(AccountLocked::class, static function () use ($auth): void {
            $auth->attempt('amir', 'Secret1234');
        }, 'پس از maxAttempts باید AccountLocked بدهد (حتی با رمز درست — deny timing)');
        $t->assertTrue(($ex->context()['retryAfter'] ?? 0) > 0, 'retryAfter باید > 0 باشد');
    });

    // HIGH: برابرسازی زمان — کاربر ناموجود ≈ کاربر واقعی (هش ساختگی Argon2id).
    $t->run('Auth برابرسازی زمان: کاربر ناموجود ≈ کاربر واقعی (بستن enumeration oracle)', function () use ($t, $mkDeps): void {
        // maxAttempts بالا تا ۲۰ تلاش قفل نشود؛ پنجرهٔ بزرگ.
        [$password, $session, $rateLimit, $policy] = $mkDeps(new LockoutPolicy(maxAttempts: 1000, windowSeconds: 3600));
        $auth = new AuthEngine($password, $session, $rateLimit, $policy);
        $auth->addCredential('real', 'Secret1234');

        $runs = 20;
        $nonTimes = [];
        $realTimes = [];
        for ($i = 0; $i < $runs; $i++) {
            $start = microtime(true);
            try { $auth->attempt('nonexistent-' . $i, 'x'); } catch (InvalidCredentials) {}
            $nonTimes[] = microtime(true) - $start;

            $start = microtime(true);
            try { $auth->attempt('real', 'wrong-pass'); } catch (InvalidCredentials) {}
            $realTimes[] = microtime(true) - $start;
        }
        $meanNon = array_sum($nonTimes) / $runs;
        $meanReal = array_sum($realTimes) / $runs;
        // کاربر ناموجود نباید بسیار سریع‌تر از کاربر واقعی باشد (هش ساختگی اجرا می‌شود).
        // باند ±۵۰٪ روی میانگین (Argon2id واریانس ~۱۰-۲۰٪ دارد؛ ۲۰ اجرا).
        $ratio = $meanNon / $meanReal;
        $t->assertTrue($ratio >= 0.5 && $ratio <= 2.0, sprintf(
            'برابرسازی زمان شکست خورد — non-existent/real = %.3f (mean non=%.4fs, real=%.4fs). هش ساختگی باید هزینهٔ مساوی داشته باشد.',
            $ratio,
            $meanNon,
            $meanReal,
        ));
    });

    // HIGH: بازتولید شناسه روی ورود موفق (ضد session fixation).
    $t->run('Auth ورود موفق → بازتولید شناسهٔ نشست (id متفاوت) + check/user', function () use ($t, $mkDeps): void {
        [$password, $session, $rateLimit, $policy] = $mkDeps();
        $auth = new AuthEngine($password, $session, $rateLimit, $policy);
        $auth->addCredential('amir', 'Secret1234');
        $idBefore = $session->id();
        $auth->attempt('amir', 'Secret1234');
        $t->assertTrue($auth->check(), 'check باید true باشد پس از ورود');
        $t->assertSame('amir', $auth->user());
        $t->assertSame('amir', $auth->id(), 'id() نام مستعار user()');
        $t->assertTrue($session->id() !== $idBefore, 'شناسهٔ نشست باید بازتولید شده باشد (ضد fixation)');
    });

    // HIGH: خروج → بازتولید شناسه (ابطال شناسهٔ پیشین).
    $t->run('Auth خروج → بازتولید شناسه + ابطال ورود', function () use ($t, $mkDeps): void {
        [$password, $session, $rateLimit, $policy] = $mkDeps();
        $auth = new AuthEngine($password, $session, $rateLimit, $policy);
        $auth->addCredential('amir', 'Secret1234');
        $auth->attempt('amir', 'Secret1234');
        $idBeforeLogout = $session->id();
        $auth->logout();
        $t->assertFalse($auth->check(), 'check باید false باشد پس از خروج');
        $t->assertTrue($session->id() !== $idBeforeLogout, 'خروج باید شناسه را بازتولید کند (ابطال شناسهٔ پیشین)');
    });

    // HIGH: مهاجرت شفاف BCRYPT → Argon2id روی ورود موفق (needsRehash).
    $t->run('Auth needsRehash: هش BCRYPT قدیمی → Argon2id در ورود بعدی', function () use ($t, $mkDeps): void {
        [$password, $session, $rateLimit, $policy] = $mkDeps();
        $auth = new AuthEngine($password, $session, $rateLimit, $policy);
        // هش BCRYPT قدیمی (الگوریتم منقضی‌شده → needsRehash=true).
        $bcryptHash = password_hash('Secret1234', \PASSWORD_BCRYPT);
        $t->assertTrue(str_starts_with($bcryptHash, '$2y$'), 'precondition: هش BCRYPT');
        $auth->addStoredCredential('amir', $bcryptHash);

        // بازخوانی هش پیش از ورود (reflection).
        $ref = new ReflectionClass($auth);
        $prop = $ref->getProperty('credentials');
        $hashBefore = $prop->getValue($auth)['amir']['hash'];
        $t->assertTrue(str_starts_with($hashBefore, '$2y$'), 'هش اولیه BCRYPT است');

        $auth->attempt('amir', 'Secret1234'); // موفق → needsRehash → Argon2id
        $hashAfter = $prop->getValue($auth)['amir']['hash'];
        $t->assertTrue(str_starts_with($hashAfter, '$argon2id$'), 'هش پس از ورود باید Argon2id باشد (مهاجرت شفاف)');
        $t->assertFalse($password->needsRehash($hashAfter), 'هش جدید نباید needsRehash داشته باشد');
    });

    // امنیتی: ناموفق → InvalidCredentials (بدون نشت وجود نام‌کاربری).
    $t->run('Auth ناموفق → InvalidCredentials (بدون افشای وجود کاربر)', function () use ($t, $mkDeps): void {
        [$password, $session, $rateLimit, $policy] = $mkDeps();
        $auth = new AuthEngine($password, $session, $rateLimit, $policy);
        $auth->addCredential('amir', 'Secret1234');
        // کاربر موجود، رمز غلط
        $t->expectException(InvalidCredentials::class, static function () use ($auth): void {
            $auth->attempt('amir', 'wrong');
        });
        // کاربر ناموجود
        $t->expectException(InvalidCredentials::class, static function () use ($auth): void {
            $auth->attempt('ghost', 'anything');
        }, 'کاربر ناموجود نیز InvalidCredentials می‌دهد (همان استثنا — بدون نشت)');
    });

    // قفل دستی مدیر → AccountLocked (بررسی ثانویه پس از verify).
    $t->run('Auth قفل دستی مدیر → AccountLocked حتی با رمز درست', function () use ($t, $mkDeps): void {
        [$password, $session, $rateLimit, $policy] = $mkDeps(new LockoutPolicy(maxAttempts: 1000, windowSeconds: 3600));
        $auth = new AuthEngine($password, $session, $rateLimit, $policy);
        $auth->addCredential('amir', 'Secret1234');
        $auth->lock('amir');
        $t->expectException(AccountLocked::class, static function () use ($auth): void {
            $auth->attempt('amir', 'Secret1234');
        }, 'حساب قفل‌شدهٔ مدیر باید AccountLocked بدهد');
    });

    // مانیفست + dependsOn اصلاح‌شده.
    $t->run('Auth مانیفست + وابستگی‌های اصلاح‌شده (rate-limit افزوده شد)', function () use ($t, $mkDeps): void {
        [$password, $session, $rateLimit, $policy] = $mkDeps();
        $e = AuthEngineFactory::create($password, $session, $rateLimit, $policy);
        $m = $e->manifest();
        $t->assertSame('engine.auth', $m->id);
        $t->assertSame('0.1.0', $m->version);
        $t->assertSame('security', $m->group);
        $t->assertSame(330, $m->phase);
        $t->assertSame(['engine.password', 'engine.session', 'engine.rate-limit'], $m->dependsOn, 'rate-limit افزوده شد (code↔disk هم‌سنگ)');
    });
};
