<?php

declare(strict_types=1);

use Tavaan\Engines\ViewComposer\ViewComposerEngine;
use Tavaan\Engines\ViewComposer\ViewComposerEngineFactory;
use Tavaan\Exception\Theme\Render;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور ViewComposer (موتور ۱۰۲، گروه ۷b).
 *
 * HIGH: وابستگی phantom engine.view حذف شد (standalone). بازگشت غیرآرایه‌ای → Render
 * (رفع رد خاموش). wildcard `*` در compose. کلیدهای اصلی داده حفظ می‌شوند.
 */
return static function (TestRunner $t): void {
    $mk = function (): ViewComposerEngine {
        $c = new ViewComposerEngine();
        $c->register();
        $c->boot();

        return $c;
    };

    // متادیفکت: کارخانه no-arg (standalone) بدون TypeError سازنده می‌سازد.
    $t->run('ViewComposer factory no-arg بدون TypeError سازنده می‌سازد', function () use ($t): void {
        $e = ViewComposerEngineFactory::create();
        $t->assertInstanceOf(ViewComposerEngine::class, $e);
        $t->assertSame('engine.view-composer', $e->manifest()->id);
    });

    // ثبت کامپوزر + ادغام داده.
    $t->run('ViewComposer composer داده را ادغام می‌کند', function () use ($t, $mk): void {
        $c = $mk();
        $c->composer('home', static fn (array $data): array => ['year' => 1405, 'app' => 'توان']);
        $data = $c->compose('home', ['who' => 'کاربر']);
        $t->assertSame(1405, $data['year']);
        $t->assertSame('توان', $data['app']);
    });

    // کلیدهای اصلی داده حفظ می‌شوند (ادغام، نه جایگزین).
    $t->run('ViewComposer کلیدهای اصلی داده را حفظ می‌کند', function () use ($t, $mk): void {
        $c = $mk();
        $c->composer('home', static fn (array $data): array => ['year' => 1405]);
        $data = $c->compose('home', ['who' => 'کاربر', 'year' => 1399]);
        $t->assertSame('کاربر', $data['who'], 'دادهٔ اصلی حفظ');
        $t->assertSame(1405, $data['year'], 'کامپوزر برتری دارد');
    });

    // بازگشت غیرآرایه‌ای → Render (رفع رد خاموش).
    $t->run('ViewComposer بازگشت غیرآرایه‌ای Render پرتاب می‌کند', function () use ($t, $mk): void {
        $c = $mk();
        $c->composer('home', static fn (array $data) => 'not-an-array');
        $t->expectException(Render::class, static function () use ($c): void {
            $c->compose('home', ['who' => 'x']);
        }, 'کامپوزر غیرآرایه‌ای باید رد شود');
    });

    // wildcard `*`: برای همهٔ نماها اجرا می‌شود.
    $t->run('ViewComposer wildcard * برای همهٔ نماها اجرا می‌شود', function () use ($t, $mk): void {
        $c = $mk();
        $c->composer('*', static fn (array $data): array => ['global' => 'shared']);
        $c->composer('home', static fn (array $data): array => ['local' => 'home-only']);
        $data = $c->compose('home', ['who' => 'x']);
        $t->assertSame('shared', $data['global'], 'wildcard اعمال شود');
        $t->assertSame('home-only', $data['local'], 'کامپوزر اختصاصی اعمال شود');
        // wildcard برای نمای دیگر هم اعمال شود.
        $data2 = $c->compose('other', ['who' => 'y']);
        $t->assertSame('shared', $data2['global'], 'wildcard برای نمای دیگر');
    });

    // count: شمارش کامپوزرهای یک نما.
    $t->run('ViewComposer count شمارش کامپوزرها', function () use ($t, $mk): void {
        $c = $mk();
        $c->composer('home', static fn (array $data): array => []);
        $c->composer('home', static fn (array $data): array => []);
        $t->assertSame(2, $c->count('home'));
        $t->assertSame(0, $c->count('none'));
    });

    // مانیفست: dependsOn = [] (phantom engine.view حذف).
    $t->run('ViewComposer manifest dependsOn خالی (phantom view removed)', function () use ($t, $mk): void {
        $m = $mk()->manifest();
        $t->assertSame([], $m->dependsOn);
        $t->assertFalse(in_array('engine.view', $m->dependsOn, true), 'view phantom حذف');
    });
};
