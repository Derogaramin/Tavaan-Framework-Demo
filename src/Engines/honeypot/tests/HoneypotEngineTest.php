<?php

declare(strict_types=1);

use Tavaan\Engines\Honeypot\HoneypotConfig;
use Tavaan\Engines\Honeypot\HoneypotEngine;
use Tavaan\Engines\Honeypot\HoneypotEngineFactory;
use Tavaan\Exception\Access\PermissionDenied;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور Honeypot (موتور ۱۲۱، گروه ۶b).
 *
 * پوشش MEDIUM: تشخیص بات چندسیگنالی (فیلد تله پر، ارسال سریع، user-agent طعمه)؛
 * field() فیلد مخفی با aria-hidden + نام پیکربندی‌شده؛ guard بات → PermissionDenied؛
 * dependsOn: [] (input-as-arg، وابستگی phantom request حذف شد).
 */

return static function (TestRunner $t): void {
    // متادیفکت: کارخانه بدون TypeError سازنده می‌سازد (Honeypot بی‌وابستگی است).
    $t->run('Honeypot factory بدون TypeError سازنده می‌سازد (standalone)', function () use ($t): void {
        $e = HoneypotEngineFactory::create();
        $t->assertInstanceOf(HoneypotEngine::class, $e);
        $t->assertTrue($e->manifest()->id !== '');
    });

    // MEDIUM: فیلد تله پر → بات.
    $t->run('Honeypot isBot: فیلد تله پر → true', function () use ($t): void {
        $hp = new HoneypotEngine();
        $t->assertTrue($hp->isBot(['name' => 'امیر', 'website_url_confirm' => 'http://spam.example']));
        $t->assertFalse($hp->isBot(['name' => 'امیر']), 'بدون فیلد تله → false');
    });

    // MEDIUM: ارسال سریع‌تر از آستانه → بات.
    $t->run('Honeypot isBot: ارسال سریع (< آستانه) → true', function () use ($t): void {
        $hp = new HoneypotEngine(new HoneypotConfig(timeThresholdSeconds: 2.0));
        // رندر فرم همین حالا → ارسال فوری (زیر ۲ ثانیه) → بات.
        $t->assertTrue($hp->isBot([], microtime(true) - 0.1));
        // ارسال پس از ۳ ثانیه → انسان.
        $t->assertFalse($hp->isBot([], microtime(true) - 3.0));
    });

    // MEDIUM: user-agent طعمه → بات.
    $t->run('Honeypot isBot: user-agent طعمه → true', function () use ($t): void {
        $hp = new HoneypotEngine(new HoneypotConfig(baitUserAgents: ['curl', 'python-requests']));
        $t->assertTrue($hp->isBot([], null, 'curl/7.88.1'));
        $t->assertTrue($hp->isBot([], null, 'python-requests/2.31'));
        $t->assertFalse($hp->isBot([], null, 'Mozilla/5.0 (Windows NT 10.0)'));
    });

    // MEDIUM: ورودی معتبر → false.
    $t->run('Honeypot isBot: ورودی معتبر (انسان) → false', function () use ($t): void {
        $hp = new HoneypotEngine();
        $t->assertFalse($hp->isBot(['name' => 'امیر', 'email' => 'a@b.c'], microtime(true) - 5.0, 'Mozilla/5.0'));
    });

    // MEDIUM: field() فیلد مخفی با aria-hidden + نام پیکربندی‌شده.
    $t->run('Honeypot field(): فیلد مخفی aria-hidden + نام پیکربندی‌شده', function () use ($t): void {
        $hp = new HoneypotEngine(new HoneypotConfig(fieldName: 'custom_honeypot'));
        $field = $hp->field();
        $t->assertTrue(str_contains($field, 'name="custom_honeypot"'), 'باید نام پیکربندی‌شده داشته باشد');
        $t->assertTrue(str_contains($field, 'aria-hidden="true"'), 'باید aria-hidden داشته باشد');
        $t->assertTrue(str_contains($field, 'tabindex="-1"'), 'باید tabindex -1 داشته باشد');
        $t->assertTrue(str_contains($field, 'autocomplete="off"'));
    });

    // guard: بات → PermissionDenied؛ غیربات → {bot: false}.
    $t->run('Honeypot guard: بات → PermissionDenied؛ غیربات → {bot:false}', function () use ($t): void {
        $hp = new HoneypotEngine();
        $result = $hp->guard(['name' => 'امیر']);
        $t->assertSame(['bot' => false], $result);
        $t->expectException(PermissionDenied::class, static function () use ($hp): void {
            $hp->guard(['website_url_confirm' => 'spam']);
        }, 'بات باید PermissionDenied بدهد');
    });

    // FIELD constant سازگاری با API قدیمی.
    $t->run('Honeypot FIELD constant = نام پیش‌فرض', function () use ($t): void {
        $t->assertSame('website_url_confirm', HoneypotEngine::FIELD);
        $t->assertSame(HoneypotConfig::DEFAULT_FIELD, HoneypotEngine::FIELD);
    });

    // مانیفست + dependsOn (phantom request حذف شد).
    $t->run('Honeypot مانیفست + dependsOn: [] (phantom request حذف شد)', function () use ($t): void {
        $e = HoneypotEngineFactory::create();
        $m = $e->manifest();
        $t->assertSame('engine.honeypot', $m->id);
        $t->assertSame('security', $m->group);
        $t->assertSame(375, $m->phase);
        $t->assertSame([], $m->dependsOn, 'phantom engine.request حذف شد (input-as-arg)');
    });
};
