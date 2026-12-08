<?php

declare(strict_types=1);

use Tavaan\Engines\EventBus\EventBusEngine;
use Tavaan\Engines\EventEmitter\EmittedEvent;
use Tavaan\Engines\EventEmitter\EventEmitterEngine;
use Tavaan\Engines\EventEmitter\EventEmitterEngineFactory;
use Tavaan\Engines\EventEmitter\Exceptions\EventEmitterEngineException;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور EventEmitter (موتور ۹۴، گروه ۹).
 *
 * پوشش: ضبط رخداد؛ واگذاری on/off به EventBus؛ اعتبارسنجی نوع رخداد (رد خالی/
 * فاصله)؛ کارخانه. مرز روشن: این ضبط‌کنندهٔ دیباگ است، نه جایگزین EventBus.
 */

return static function (TestRunner $t): void {
    // کارخانه بدون bus → مستقل.
    $t->run('EventEmitter factory بدون bus سازنده می‌سازد + dependsOn خالی', function () use ($t): void {
        $e = EventEmitterEngineFactory::create();
        $t->assertInstanceOf(EventEmitterEngine::class, $e);
        $t->assertSame('engine.event-emitter', $e->manifest()->id);
        $t->assertSame([], $e->manifest()->dependsOn, 'ضبط‌کنندهٔ مستقل — بدون وابستگی');
    });

    // ضبط رخداد.
    $t->run('EventEmitter record: emit → EmittedEvent ضبط می‌شود', function () use ($t): void {
        $e = new EventEmitterEngine();
        $e->emit('boot.start');
        $e->emit('boot.end', ['ms' => 12]);
        $t->assertSame(2, $e->count());
        $emitted = $e->emitted();
        $t->assertInstanceOf(EmittedEvent::class, $emitted[0]);
        $t->assertSame('boot.start', $emitted[0]->type);
        $t->assertSame(['ms' => 12], $emitted[1]->data);
    });

    // واگذاری on به EventBus — شنونده از طریق bus اجرا می‌شود.
    $t->run('EventEmitter on/off delegation: on → bus شنونده را اجرا می‌کند', function () use ($t): void {
        $bus = new EventBusEngine();
        $e = new EventEmitterEngine($bus);
        $received = [];
        $e->on('user.created', static function (array $ev) use (&$received): void {
            $received[] = $ev['type'] ?? '';
        });
        $e->emit('user.created', ['id' => 1]);
        $t->assertSame(1, count($received), 'شنوندهٔ bus باید از طریق emit اجرا شود');
        $t->assertSame('user.created', $received[0]);
        // off بدون خطا (best-effort).
        $e->off('user.created');
        $t->assertTrue(true, 'off باید بدون خطا کار کند');
    });

    // اعتبارسنجی نوع رخداد — رد خالی/فاصله.
    $t->run('EventEmitter type validation: رد خالی/فاصله/نامعتبر', function () use ($t): void {
        $e = new EventEmitterEngine();
        $t->expectException(EventEmitterEngineException::class, static function () use ($e): void {
            $e->emit(''); // خالی
        });
        $t->expectException(EventEmitterEngineException::class, static function () use ($e): void {
            $e->emit('bad event'); // فاصله ممنوع
        });
        $t->expectException(EventEmitterEngineException::class, static function () use ($e): void {
            $e->emit('bad!event'); // ! ممنوع
        });
        // نوع معتبر باید پذیرفته شود.
        $e->emit('app.user.login.v2');
        $t->assertSame(1, $e->count());
    });

    // سقف FIFO ۱۰۰۰۰.
    $t->run('EventEmitter cap: ۱۲۰۰۰ emit → سقف ۱۰۰۰۰ نگه داشته', function () use ($t): void {
        $e = new EventEmitterEngine();
        for ($i = 0; $i < 12000; $i++) {
            $e->emit('tick', $i);
        }
        $t->assertSame(10000, $e->count(), 'باید به ۱۰۰۰۰ سقف شود');
    });
};
