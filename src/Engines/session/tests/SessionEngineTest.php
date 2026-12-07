<?php

declare(strict_types=1);

use Tavaan\Engines\CacheEngine;
use Tavaan\Engines\Session\SessionConfig;
use Tavaan\Engines\Session\SessionEngine;
use Tavaan\Engines\Session\SessionEngineFactory;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور Session (موتور ۳۱، گروه ۶b).
 *
 * پوشش HIGH (cross-group B): Cache-backed بار نشست؛ کوکی HttpOnly + SameSite=Lax؛
 * regenerate کلید Cache قدیم را حذف می‌کند (ضد fixation)؛ destroy کلید را حذف +
 * کوکی منقضی پخش می‌کند؛ داده در درخواست دوم (resume) زنده می‌ماند.
 * پوشش cross-group C: consumeNonce/isNonceConsumed (single-use کپچا — بستن بازپخش).
 */

return static function (TestRunner $t): void {
    $mk = function (): array {
        $cache = new CacheEngine();
        $session = new SessionEngine($cache, new SessionConfig());

        return [$cache, $session];
    };

    // متادیفکت: کارخانه با تزریق Cache + SessionConfig بدون TypeError سازنده می‌سازد.
    $t->run('Session factory با Cache + SessionConfig بدون TypeError سازنده می‌سازد', function () use ($t): void {
        $cache = new CacheEngine();
        $e = SessionEngineFactory::create($cache, new SessionConfig());
        $t->assertInstanceOf(SessionEngine::class, $e);
        $t->assertTrue($e->manifest()->id !== '');
    });

    // HIGH: کوکی HttpOnly + SameSite=Lax.
    $t->run('Session cookieHeader شامل HttpOnly + SameSite=Lax است', function () use ($t, $mk): void {
        [, $session] = $mk();
        $session->start();
        $header = $session->cookieHeader();
        $t->assertTrue(str_contains($header, 'HttpOnly'), 'باید HttpOnly داشته باشد');
        $t->assertTrue(str_contains($header, 'SameSite=Lax'), 'باید SameSite=Lax داشته باشد');
        $t->assertTrue(str_contains($header, 'tavaan_session='), 'باید نام کوکی داشته باشد');
    });

    // HIGH: regenerate کلید Cache قدیم را حذف می‌کند.
    $t->run('Session regenerate کلید Cache قدیم را حذف می‌کند (ضد fixation)', function () use ($t, $mk): void {
        [, $session] = $mk();
        $id1 = $session->start();
        $session->set('user', 'امیر');
        $id2 = $session->regenerate();
        $t->assertTrue($id1 !== $id2, 'شناسه باید عوض شود');
        $t->assertFalse($session->exists($id1), 'کلید Cache قدیم باید حذف شده باشد');
        $t->assertTrue($session->exists($id2), 'کلید Cache جدید باید موجود باشد');
        $t->assertSame('امیر', $session->get('user'), 'داده باید حفظ شود');
    });

    // HIGH: destroy کلید Cache را حذف + کوکی منقضی پخش می‌کند.
    $t->run('Session destroy کلید Cache را حذف + کوکی منقضی پخش می‌کند', function () use ($t, $mk): void {
        [, $session] = $mk();
        $id = $session->start();
        $t->assertTrue($session->exists($id));
        $session->destroy();
        $t->assertFalse($session->exists($id), 'کلید Cache باید حذف شده باشد');
        $expired = $session->cookieHeader();
        $t->assertTrue(str_contains($expired, 'Max-Age=0') || str_contains($expired, 'Expires=Thu, 01 Jan 1970'), 'باید کوکی منقضی پخش کند');
    });

    // HIGH: داده در درخواست دوم (resume با شناسه) زنده می‌ماند.
    $t->run('Session داده در درخواست دوم (resume) از Cache زنده می‌ماند', function () use ($t, $mk): void {
        [$cache, $session] = $mk();
        $id = $session->start();
        $session->set('user', 'امیر');
        $session->set('level', 3);

        // شبیه‌سازی درخواست دوم: موتور تازه با همان Cache، resume با شناسه.
        $session2 = new SessionEngine($cache, new SessionConfig());
        $session2->resume($id);
        $t->assertSame('امیر', $session2->get('user'));
        $t->assertSame(3, $session2->get('level'));
        $t->assertTrue($session2->has('user'));
        $session2->remove('level');
        $t->assertFalse($session2->has('level'));
    });

    // strict mode: شناسهٔ ناشناخته رد می‌شود.
    $t->run('Session strict mode: resume با شناسهٔ ناشناخته → رد', function () use ($t): void {
        $cache = new CacheEngine();
        $session = new SessionEngine($cache, new SessionConfig(useStrictMode: true));
        $t->expectException(\Tavaan\Exception\Access\InvalidCredentials::class, static function () use ($session): void {
            $session->resume('ffffffffffffffffffffffffffffffff');
        }, 'شناسهٔ ناشناخته باید رد شود (strict mode)');
    });

    // cross-group C: consumeNonce single-use (اولین true، دومین false).
    $t->run('Session consumeNonce: اولین مصرف true، دومین false (single-use کپچا)', function () use ($t, $mk): void {
        [, $session] = $mk();
        $session->start();
        $nonce = bin2hex(random_bytes(16));
        $t->assertTrue($session->consumeNonce($nonce), 'اولین consume باید true باشد');
        $t->assertTrue($session->isNonceConsumed($nonce), 'nonce باید مصرف‌شده باشد');
        $t->assertFalse($session->consumeNonce($nonce), 'دومین consume باید false باشد (بازپخش رد)');
        $t->assertTrue($session->consumeNonce('different-nonce'), 'nonce متفاوت باید true باشد');
    });

    // set/get/remove/write-through به Cache.
    $t->run('Session set/get/remove write-through به Cache', function () use ($t, $mk): void {
        [, $session] = $mk();
        $session->start();
        $session->set('k', 'v');
        $t->assertSame('v', $session->get('k'));
        $t->assertTrue($session->has('k'));
        $session->remove('k');
        $t->assertFalse($session->has('k'));
        $t->assertSame('default', $session->get('k', 'default'));
    });

    // مانیفست + dependsOn.
    $t->run('Session مانیفست + dependsOn (engine.cache هم‌سنگ)', function () use ($t): void {
        $e = SessionEngineFactory::create(new CacheEngine(), new SessionConfig());
        $m = $e->manifest();
        $t->assertSame('engine.session', $m->id);
        $t->assertSame('security', $m->group);
        $t->assertSame(400, $m->phase);
        $t->assertSame(['engine.cache'], $m->dependsOn);
    });
};
