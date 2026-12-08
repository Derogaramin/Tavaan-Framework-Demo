<?php

declare(strict_types=1);

use Tavaan\Engines\CacheEngine;
use Tavaan\Engines\FlashMessages\FlashMessagesEngine;
use Tavaan\Engines\FlashMessages\FlashMessagesEngineFactory;
use Tavaan\Engines\Session\SessionConfig;
use Tavaan\Engines\Session\SessionEngine;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور FlashMessages (موتور ۱۰۴، گروه ۷a).
 *
 * CRITICAL: session-backed — پیام‌ها در Session نگه‌داری می‌شوند تا در درخواست دوم
 * (پس از بازهدایت) زنده بمانند. take() یک‌بارمصرف است؛ takeType() فقط یک نوع؛
 * keep() نوع‌ها را برای درخواست بعد نگه می‌دارد.
 */
return static function (TestRunner $t): void {
    $mk = function (): array {
        $cache = new CacheEngine();
        $session = new SessionEngine($cache, new SessionConfig());
        $session->start();

        return [$cache, $session, new FlashMessagesEngine($session)];
    };

    // متادیفکت: کارخانه با تزریق Session بدون TypeError سازنده می‌سازد.
    $t->run('FlashMessages factory با Session بدون TypeError سازنده می‌سازد', function () use ($t): void {
        $cache = new CacheEngine();
        $session = new SessionEngine($cache, new SessionConfig());
        $session->start();
        $e = FlashMessagesEngineFactory::create($session);
        $t->assertInstanceOf(FlashMessagesEngine::class, $e);
        $t->assertSame('engine.flash-messages', $e->manifest()->id);
    });

    // CRITICAL: flash → redirect → take در یک نمونهٔ دوم با Session ازسرگیری‌شده زنده می‌ماند.
    $t->run('FlashMessages flash→redirect→take با Session در درخواست دوم زنده می‌ماند', function () use ($t, $mk): void {
        [$cache, $session, $flash] = $mk();
        $flash->flash('success', 'ذخیره شد');
        $flash->flash('error', 'خطا');
        $id = $session->id();

        // شبیه‌سازی درخواست دوم: موتور تازه با همان Cache، resume با شناسه.
        $session2 = new SessionEngine($cache, new SessionConfig());
        $session2->resume($id);
        $flash2 = new FlashMessagesEngine($session2);
        $taken = $flash2->take();
        $t->assertSame(['ذخیره شد'], $taken['success']);
        $t->assertSame(['خطا'], $taken['error']);
    });

    // take() یک‌بارمصرف: فراخوانی دوم خالی است.
    $t->run('FlashMessages take یک‌بارمصرف است (فراخوانی دوم خالی)', function () use ($t, $mk): void {
        [, , $flash] = $mk();
        $flash->flash('success', 'a');
        $t->assertSame(1, $flash->count());
        $first = $flash->take();
        $t->assertSame(['a'], $first['success']);
        $second = $flash->take();
        $t->assertSame([], $second, 'فراخوانی دوم take باید خالی باشد');
        $t->assertSame(0, $flash->count());
    });

    // takeType() فقط یک نوع را پاک می‌کند.
    $t->run('FlashMessages takeType فقط یک نوع را پاک می‌کند', function () use ($t, $mk): void {
        [, , $flash] = $mk();
        $flash->flash('success', 'ok');
        $flash->flash('error', 'bad');
        $errors = $flash->takeType('error');
        $t->assertSame(['bad'], $errors);
        $t->assertTrue($flash->has('success'), 'success باید باقی بماند');
        $t->assertFalse($flash->has('error'), 'error باید پاک شود');
        $t->assertSame(['ok'], $flash->get('success'), 'get غیرمخرب');
    });

    // keep() نوع‌ها را برای درخواست بعد نگه می‌دارد.
    $t->run('FlashMessages keep نوع‌ها را برای درخواست بعد نگه می‌دارد', function () use ($t, $mk): void {
        [$cache, $session, $flash] = $mk();
        $flash->flash('info', 'نگه‌دار');
        $flash->keep('info');
        $id = $session->id();

        $session2 = new SessionEngine($cache, new SessionConfig());
        $session2->resume($id);
        $flash2 = new FlashMessagesEngine($session2);
        $taken = $flash2->take();
        $t->assertSame(['نگه‌دار'], $taken['info'], 'نوع نگه‌داری‌شده پس از take دوباره ظاهر می‌شود');
    });

    // نشست خالی → take() برمی‌گرداند [].
    $t->run('FlashMessages نشست خالی take خالی برمی‌گرداند', function () use ($t, $mk): void {
        [, , $flash] = $mk();
        $t->assertSame([], $flash->take());
        $t->assertSame(0, $flash->count());
        $t->assertFalse($flash->has('anything'));
    });
};
