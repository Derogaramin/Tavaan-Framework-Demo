<?php

declare(strict_types=1);

use Tavaan\Engines\CacheEngine;
use Tavaan\Engines\Clock\ClockEngine;
use Tavaan\Engines\Csrf\CsrfConfig;
use Tavaan\Engines\Csrf\CsrfEngine;
use Tavaan\Engines\Csrf\CsrfEngineFactory;
use Tavaan\Engines\Session\SessionConfig;
use Tavaan\Engines\Session\SessionEngine;
use Tavaan\Exception\Access\Csrf as CsrfException;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور CSRF (موتور ۲۶، گروه ۶b).
 *
 * پوشش MEDIUM: حالت single-use (چرخش پس از تأیید موفق → دومین تأیید رد)؛ TTL
 * (توکن منقضی‌شده رد)؛ چرخش توکن متفاوت؛ field() فیلد مخفی فرم با توکن؛ رفع
 * side-effect ضرب تنبل در validate (نبود توکن → Access\Csrf، نه ضرب).
 */

return static function (TestRunner $t): void {
    $mk = function (?CsrfConfig $config = null): array {
        $cache = new CacheEngine();
        $session = new SessionEngine($cache, new SessionConfig());
        $session->start();
        $clock = new ClockEngine();

        return [$session, $clock, $config ?? new CsrfConfig()];
    };

    // متادیفکت: کارخانه با Session + Clock بدون TypeError.
    $t->run('Csrf factory با Session + Clock بدون TypeError سازنده می‌سازد', function () use ($t, $mk): void {
        [$session, $clock, $config] = $mk();
        $e = CsrfEngineFactory::create($session, $clock, $config);
        $t->assertInstanceOf(CsrfEngine::class, $e);
        $t->assertTrue($e->manifest()->id !== '');
    });

    // MEDIUM: single-use — validate موفق → چرخش → دومین validate همان توکن رد.
    $t->run('Csrf singleUse: validate موفق → چرخش → دومین validate رد', function () use ($t): void {
        $cache = new CacheEngine();
        $session = new SessionEngine($cache, new SessionConfig());
        $session->start();
        $csrf = new CsrfEngine($session, new ClockEngine(), new CsrfConfig(singleUse: true));
        $token = $csrf->token();
        $csrf->validate($token); // موفق → چرخش
        $t->expectException(CsrfException::class, static function () use ($csrf, $token): void {
            $csrf->validate($token); // توکن قدیمی دیگر معتبر نیست
        }, 'دومین validate توکن singleUse باید رد شود (بازپخش بسته)');
    });

    // MEDIUM: TTL — توکن منقضی‌شده رد.
    $t->run('Csrf TTL: توکن منقضی‌شده → Access\Csrf', function () use ($t): void {
        $cache = new CacheEngine();
        $session = new SessionEngine($cache, new SessionConfig());
        $session->start();
        $clock = new ClockEngine();
        $now = new \DateTimeImmutable('2026-12-07T12:00:00+00:00');
        $clock->freezeAt($now);
        $csrf = new CsrfEngine($session, $clock, new CsrfConfig(ttlSeconds: 60));
        $token = $csrf->token();
        $csrf->validate($token); // درون TTL → موفق
        // ۱۰ دقیقه بعد → منقضی
        $clock->freezeAt($now->modify('+10 minutes'));
        $t->expectException(CsrfException::class, static function () use ($csrf, $token): void {
            $csrf->validate($token);
        }, 'توکن منقضی باید رد شود');
        $clock->unfreeze();
    });

    // MEDIUM: rotate توکن متفاوت.
    $t->run('Csrf rotate: توکن متفاوت تولید می‌کند', function () use ($t, $mk): void {
        [$session, $clock, $config] = $mk();
        $csrf = new CsrfEngine($session, $clock, $config);
        $t1 = $csrf->token();
        $t2 = $csrf->rotate();
        $t->assertTrue($t1 !== $t2, 'چرخش باید توکن متفاوت بدهد');
        $t->assertSame(64, strlen($t2), 'توکن باید ۶۴ هگز نویسه (۳۲ بایت) باشد');
        $csrf->validate($t2); // توکن جدید باید معتبر باشد
    });

    // MEDIUM: field() فیلد مخفی فرم با توکن + meta().
    $t->run('Csrf field(): فیلد hidden با توکن + meta()', function () use ($t, $mk): void {
        [$session, $clock, $config] = $mk();
        $csrf = new CsrfEngine($session, $clock, $config);
        $token = $csrf->token();
        $field = $csrf->field();
        $t->assertTrue(str_contains($field, '<input type="hidden"'), 'باید فیلد hidden باشد');
        $t->assertTrue(str_contains($field, 'name="_csrf_token"'), 'باید نام _csrf_token داشته باشد');
        $t->assertTrue(str_contains($field, 'value="' . $token . '"'), 'باید مقدار توکن داشته باشد');
        $meta = $csrf->meta();
        $t->assertTrue(str_contains($meta, '<meta name="csrf-token"'), 'meta باید csrf-token باشد');
        $t->assertTrue(str_contains($meta, $token));
    });

    // امنیتی: validate بدون توکن موجود → Access\Csrf (نه ضرب تنزل side-effect).
    $t->run('Csrf validate بدون توکن موجود → Access\Csrf (بدون ضرب تنزل)', function () use ($t): void {
        $cache = new CacheEngine();
        $session = new SessionEngine($cache, new SessionConfig());
        $session->start();
        $csrf = new CsrfEngine($session, new ClockEngine());
        // هیچ token() فراخوانی نشده → نباید validate توکن تنبلی ضرب کند.
        $t->expectException(CsrfException::class, static function () use ($csrf): void {
            $csrf->validate('anything');
        }, 'validate بدون توکن ذخیره‌شده باید Access\Csrf بدهد (نه ضرب تنزل side-effect)');
    });

    // توکن غلط رد می‌شود (hash_equals ثابت‌زمانی).
    $t->run('Csrf validate توکن غلط → Access\Csrf', function () use ($t, $mk): void {
        [$session, $clock, $config] = $mk();
        $csrf = new CsrfEngine($session, $clock, $config);
        $csrf->token();
        $t->expectException(CsrfException::class, static function () use ($csrf): void {
            $csrf->validate('توکن قلابی');
        }, 'توکن غلط باید رد شود');
    });

    // مانیفست + dependsOn.
    $t->run('Csrf مانیفست + dependsOn (clock افزوده شد)', function () use ($t, $mk): void {
        [$session, $clock, $config] = $mk();
        $e = CsrfEngineFactory::create($session, $clock, $config);
        $m = $e->manifest();
        $t->assertSame('engine.csrf', $m->id);
        $t->assertSame('security', $m->group);
        $t->assertSame(350, $m->phase);
        $t->assertSame(['engine.session', 'engine.clock'], $m->dependsOn, 'clock افزوده شد');
    });
};
