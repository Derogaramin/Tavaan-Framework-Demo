<?php

declare(strict_types=1);

use Tavaan\Engines\LazyProxy\LazyProxy;
use Tavaan\Engines\LazyProxy\LazyProxyEngine;
use Tavaan\Engines\LazyProxy\LazyProxyEngineFactory;
use Tavaan\Exception\Infrastructure\Hydration;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('LazyProxyEngine مانیفست + کارخانه واقعی', function () use ($t): void {
        $e = LazyProxyEngineFactory::create();
        $t->assertInstanceOf(LazyProxyEngine::class, $e);
        $m = $e->manifest();
        $t->assertSame('engine.lazy-proxy', $m->id);
        $t->assertSame([], $m->dependsOn);
    });

    $t->run('LazyProxy بازگشت خود پروکسی را رد می‌کند (نه segfault)', function () use ($t): void {
        $lazy = new LazyProxyEngine();
        $lazy->register();
        $lazy->boot();
        $proxy = null;
        $proxy = $lazy->proxy(static function () use (&$proxy): object { return $proxy; });
        $t->expectException(Hydration::class, static fn (): mixed => $proxy->heavy, 'loader returning self باید Hydration پرتاب کند (نه segfault)');
    });

    $t->run('LazyProxy __debugInfo نشتی نمی‌دهد (بدون Closure)', function () use ($t): void {
        $lazy = new LazyProxyEngine();
        $lazy->register();
        $lazy->boot();
        $proxy = $lazy->proxy(static fn (): object => (object) ['secret' => 'CREDENTIAL']);
        $info = $proxy->__debugInfo();
        $t->assertSame(['loaded', 'targetClass'], array_keys($info));
        $t->assertFalse($info['loaded']);
        $serialized = serialize($info);
        $t->assertFalse(str_contains($serialized, 'Closure'), 'debugInfo نباید Closure را نشت دهد');
        $t->assertFalse(str_contains($serialized, 'CREDENTIAL'), 'debugInfo نباید هدف خام را نشت دهد');
    });

    $t->run('LazyProxy هدف null را با خطای صریح رد می‌کند', function () use ($t): void {
        $lazy = new LazyProxyEngine();
        $lazy->register();
        $lazy->boot();
        $proxy = $lazy->proxy(static fn (): ?object => null);
        $t->expectException(Hydration::class, static fn (): mixed => $proxy->heavy, 'null target باید Hydration پرتاب کند');
    });

    $t->run('LazyProxy بارگذار فقط یک‌بار فراخوانی می‌شود (cache)', function () use ($t): void {
        $lazy = new LazyProxyEngine();
        $lazy->register();
        $lazy->boot();
        $calls = 0;
        $proxy = $lazy->proxy(static function () use (&$calls): object {
            $calls++;
            return (object) ['v' => 1];
        });
        $proxy->v;
        $proxy->v;
        $t->assertSame(1, $calls, 'بارگذار باید فقط یک‌بار فراخوانی شود');
        $t->assertTrue($proxy->isLoaded());
        $proxy->dispose();
        $t->assertFalse($proxy->isLoaded());
    });

    $t->run('LazyProxy __set رد می‌شود (نمای فقط‌خواندنی)', function () use ($t): void {
        $lazy = new LazyProxyEngine();
        $lazy->register();
        $lazy->boot();
        $proxy = $lazy->proxy(static fn (): object => (object) ['v' => 1]);
        $t->expectException(Hydration::class, static function () use ($proxy): void {
            $proxy->foo = 1;
        }, 'پروکسی فقط‌خواندنی است');
    });
};
