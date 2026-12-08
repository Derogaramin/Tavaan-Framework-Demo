<?php

declare(strict_types=1);

use Tavaan\Engines\CacheEngine;
use Tavaan\Engines\Localization\LocaleConfig;
use Tavaan\Engines\Localization\LocalizationEngine;
use Tavaan\Engines\Localization\LocalizationEngineFactory;
use Tavaan\Engines\Session\SessionConfig;
use Tavaan\Engines\Session\SessionEngine;
use Tavaan\Exception\Configuration\ConfigInvalid;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور Localization (موتور ۹۵، گروه ۷b).
 *
 * MEDIUM: LocaleConfig VO (fa/en/ar)؛ Session اختیاری برای ماندگاری؛
 * negotiate هدر Accept-Language. پیش‌فرض‌ها Persian-first (fa/rtl).
 */
return static function (TestRunner $t): void {
    $mk = function (): LocalizationEngine {
        $l = new LocalizationEngine();
        $l->register();
        $l->boot();

        return $l;
    };

    // کارخانه no-arg (effectively) بدون TypeError سازنده می‌سازد.
    $t->run('Localization factory no-arg بدون TypeError سازنده می‌سازد', function () use ($t): void {
        $e = LocalizationEngineFactory::create();
        $t->assertInstanceOf(LocalizationEngine::class, $e);
        $t->assertSame('engine.localization', $e->manifest()->id);
    });

    // پیش‌فرض fa + rtl (Persian-first).
    $t->run('Localization پیش‌فرض fa + rtl (Persian-first)', function () use ($t, $mk): void {
        $l = $mk();
        $t->assertSame('fa', $l->locale());
        $t->assertSame('rtl', $l->direction());
    });

    // setLocale('en') → ltr.
    $t->run('Localization setLocale en → ltr', function () use ($t, $mk): void {
        $l = $mk();
        $l->setLocale('en');
        $t->assertSame('en', $l->locale());
        $t->assertSame('ltr', $l->direction());
    });

    // setLocale('ar') → rtl.
    $t->run('Localization setLocale ar → rtl', function () use ($t, $mk): void {
        $l = $mk();
        $l->setLocale('ar');
        $t->assertSame('rtl', $l->direction());
    });

    // setLocale نامجاز → ConfigInvalid.
    $t->run('Localization setLocale نامجاز ConfigInvalid پرتاب می‌کند', function () use ($t, $mk): void {
        $l = $mk();
        $t->expectException(ConfigInvalid::class, static function () use ($l): void {
            $l->setLocale('fr');
        }, 'locale نامجاز باید رد شود');
    });

    // available: لیست localeهای مجاز.
    $t->run('Localization available لیست localeهای مجاز', function () use ($t, $mk): void {
        $l = $mk();
        $t->assertSame(['fa', 'en', 'ar'], $l->available());
    });

    // negotiate: Accept-Language → بهترین تطابق.
    $t->run('Localization negotiate Accept-Language بهترین تطابق', function () use ($t, $mk): void {
        $l = $mk();
        $t->assertSame('en', $l->negotiate('en-US,en;q=0.9,fa;q=0.8'));
        $t->assertSame('fa', $l->negotiate('fa-IR,fa;q=0.9'));
        $t->assertSame('ar', $l->negotiate('ar,en;q=0.5'));
        // عدم تطابق → default (fa).
        $t->assertSame('fa', $l->negotiate('zh-CN,fr;q=0.9'));
        // هدر خالی → default.
        $t->assertSame('fa', $l->negotiate(''));
    });

    // LocaleConfig VO: پیکربندی سفارشی.
    $t->run('Localization LocaleConfig سفارشی', function () use ($t): void {
        $cfg = new LocaleConfig(supported: ['en', 'de'], default: 'en', fallback: 'en');
        $l = new LocalizationEngine($cfg);
        $l->register();
        $l->boot();
        $t->assertSame('en', $l->locale());
        $t->assertSame('ltr', $l->direction());
        $t->assertSame(['en', 'de'], $l->available());
        // fa اکنون نامجاز است.
        $t->expectException(ConfigInvalid::class, static function () use ($l): void {
            $l->setLocale('fa');
        }, 'fa در config سفارشی نامجاز است');
        $l->shutdown();
    });

    // Session persistence: locale بین نمونه‌ها ماندگار است.
    $t->run('Localization Session persistence locale ماندگار', function () use ($t): void {
        $session = new SessionEngine(new CacheEngine(), new SessionConfig());
        $session->start();
        $l1 = new LocalizationEngine(new LocaleConfig(), $session);
        $l1->register();
        $l1->boot();
        $l1->setLocale('en');
        $t->assertSame('en', $l1->locale());
        $l1->shutdown();
        // نمونهٔ دوم از همان session locale را بازیابی می‌کند.
        $l2 = new LocalizationEngine(new LocaleConfig(), $session);
        $l2->register();
        $l2->boot();
        $t->assertSame('en', $l2->locale(), 'locale باید از session بازیابی شود');
        $l2->shutdown();
        $session->destroy();
    });

    // مانیفست: dependsOn = [] (standalone؛ یا engine.session اگر تزریق شود).
    $t->run('Localization manifest dependsOn خالی (standalone)', function () use ($t, $mk): void {
        $m = $mk()->manifest();
        $t->assertSame([], $m->dependsOn);
        $t->assertSame('engine.localization', $m->id);
    });
};
