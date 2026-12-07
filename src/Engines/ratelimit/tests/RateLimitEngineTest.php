<?php

declare(strict_types=1);

use Tavaan\Engines\CacheEngine;
use Tavaan\Engines\Clock\ClockEngine;
use Tavaan\Engines\RateLimit\RateLimitConfig;
use Tavaan\Engines\RateLimit\RateLimitEngine;
use Tavaan\Engines\RateLimit\RateLimitEngineFactory;
use Tavaan\Exception\Access\RateLimit as RateLimitException;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور Rate Limit (موتور ۲۷، گروه ۶b).
 *
 * پوشش LOW: پنجرهٔ ثابت (۵ مجاز، ۶م مسدود)؛ clear برای بازنشانی (استفاده از Auth)؛
 * پنجرهٔ لغزان (decay پس از عبور از پنجره)؛ پیشوند کلید قابل‌پیکربندی؛ enforce.
 */

return static function (TestRunner $t): void {
    // متادیفکت: کارخانه با Cache بدون TypeError.
    $t->run('RateLimit factory با Cache بدون TypeError سازنده می‌سازد', function () use ($t): void {
        $e = RateLimitEngineFactory::create(new CacheEngine());
        $t->assertInstanceOf(RateLimitEngine::class, $e);
        $t->assertTrue($e->manifest()->id !== '');
    });

    // LOW: پنجرهٔ ثابت — ۵ مجاز، ۶م مسدود.
    $t->run('RateLimit پنجرهٔ ثابت: ۵ مجاز، ۶م مسدود + retryAfter', function () use ($t): void {
        $rl = new RateLimitEngine(new CacheEngine());
        for ($i = 0; $i < 5; $i++) {
            $r = $rl->attempt('login:amir', 5, 60);
            $t->assertTrue($r['allowed'], 'تلاش ' . ($i + 1) . ' باید مجاز باشد');
        }
        $blocked = $rl->attempt('login:amir', 5, 60);
        $t->assertFalse($blocked['allowed'], '۶م باید مسدود شود');
        $t->assertTrue($blocked['retryAfter'] > 0, 'retryAfter باید > 0 باشد');
        $t->assertSame(0, $blocked['remaining']);
        // کلید دیگر متأثر نمی‌شود.
        $other = $rl->attempt('login:other', 5, 60);
        $t->assertTrue($other['allowed'], 'کلید دیگر نباید متأثر شود');
    });

    // LOW: clear → بازنشانی کامل.
    $t->run('RateLimit clear → بازنشانی کامل (استفاده از Auth پس از ورود موفق)', function () use ($t): void {
        $rl = new RateLimitEngine(new CacheEngine());
        $rl->attempt('k', 3, 60); // count 1, remaining 2
        $r2 = $rl->attempt('k', 3, 60); // count 2, remaining 1
        $t->assertSame(1, $r2['remaining'], '۱ تلاش باقی‌مانده');
        $rl->clear('k');
        $after = $rl->attempt('k', 3, 60); // شمارش تازه → count 1, remaining 2
        $t->assertTrue($after['allowed']);
        $t->assertSame(2, $after['remaining'], 'پس از clear باید full remaining باشد');
    });

    // LOW: enforce پس از سقف → استثنا.
    $t->run('RateLimit enforce پس از سقف → RateLimit استثنا', function () use ($t): void {
        $rl = new RateLimitEngine(new CacheEngine());
        $rl->attempt('k', 2, 60);
        $rl->attempt('k', 2, 60);
        $t->expectException(RateLimitException::class, static function () use ($rl): void {
            $rl->enforce('k', 2, 60);
        }, 'سومین enforce باید استثنا بدهد');
    });

    // LOW: sliding-window — decay پس از عبور از پنجره.
    $t->run('RateLimit sliding-window: decay پس از عبور Clock از پنجره', function () use ($t): void {
        $clock = new ClockEngine();
        $now = new \DateTimeImmutable('2026-12-07T12:00:00+00:00');
        $clock->freezeAt($now);
        $rl = new RateLimitEngine(new CacheEngine(), new RateLimitConfig(strategy: 'sliding'), $clock);
        // ۵ تلاش در t=0 → همه مجاز.
        for ($i = 0; $i < 5; $i++) {
            $t->assertTrue($rl->attempt('k', 5, 60)['allowed']);
        }
        // t=59 (درون پنجره ۶۰ثانیه) → ۶م مسدود (پنجره لغزان هنوز ۵ تای t=0 را دارد).
        $clock->freezeAt($now->modify('+59 seconds'));
        $t->assertFalse($rl->attempt('k', 5, 60)['allowed'], 'درون پنجره باید مسدود شود (sliding)');
        // t=61 (پس از پنجره) → decay → مجاز.
        $clock->freezeAt($now->modify('+61 seconds'));
        $t->assertTrue($rl->attempt('k', 5, 60)['allowed'], 'پس از عبور پنجره باید decay و مجاز شود');
        $clock->unfreeze();
    });

    // پیشوند کلید قابل‌پیکربندی.
    $t->run('RateLimit پیشوند کلید قابل‌پیکربندی', function () use ($t): void {
        $cache = new CacheEngine();
        $rl = new RateLimitEngine($cache, new RateLimitConfig(prefix: 'custom-rl:'));
        $rl->attempt('k', 5, 60);
        $t->assertTrue($cache->has('custom-rl:k'), 'باید با پیشوند پیکربندی‌شده ذخیره شود');
        $t->assertFalse($cache->has('rl:k'), 'نباید پیشوند پیش‌فرض داشته باشد');
    });

    // مانیفست + dependsOn.
    $t->run('RateLimit مانیفست + dependsOn (engine.cache هم‌سنگ)', function () use ($t): void {
        $e = RateLimitEngineFactory::create(new CacheEngine());
        $m = $e->manifest();
        $t->assertSame('engine.rate-limit', $m->id);
        $t->assertSame('security', $m->group);
        $t->assertSame(360, $m->phase);
        $t->assertSame(['engine.cache'], $m->dependsOn);
    });
};
