<?php

declare(strict_types=1);

use Tavaan\Engines\IdentityMap\IdentityMapEngine;
use Tavaan\Engines\IdentityMap\IdentityMapEngineFactory;
use Tavaan\Exception\Infrastructure\IdentityMap as IdentityMapConflict;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('IdentityMapEngine مانیفست + کارخانه واقعی', function () use ($t): void {
        $e = IdentityMapEngineFactory::create();
        $t->assertInstanceOf(IdentityMapEngine::class, $e);
        $t->assertSame('engine.identity-map', $e->manifest()->id);
        $t->assertSame([], $e->manifest()->dependsOn);
    });

    $t->run('IdentityMap LRU: عبور از CAP قدیمی‌ترین را اخراج می‌کند', function () use ($t): void {
        $map = new IdentityMapEngine();
        $map->register();
        $map->boot();
        for ($i = 1; $i <= IdentityMapEngine::CAP + 1; $i++) {
            $map->set('t', $i, new \stdClass());
        }
        $t->assertSame(IdentityMapEngine::CAP, $map->count(), 'count باید پس از اخراج به CAP برگردد');
        $t->assertFalse($map->has('t', 1), 'قدیمی‌ترین ورودی (id=1) باید اخراج شده باشد');
        $t->assertTrue($map->has('t', 2), 'ورودی دوم باید باقی بماند');
        $map->shutdown();
    });

    $t->run('IdentityMap تضاد: نمونهٔ متفاوت با کلید یکسان رد می‌شود', function () use ($t): void {
        $map = new IdentityMapEngine();
        $map->register();
        $map->boot();
        $a = new \stdClass();
        $map->set('t', 1, $a);
        $t->expectException(IdentityMapConflict::class, static function () use ($map): void {
            $map->set('t', 1, new \stdClass());
        }, 'نمونهٔ متفاوت باید تضاد ایجاد کند');
        $t->assertTrue($map->get('t', 1) === $a, 'نمونهٔ اصلی باید باقی بماند');
        $map->shutdown();
    });

    $t->run('IdentityMap clear و has', function () use ($t): void {
        $map = new IdentityMapEngine();
        $map->register();
        $map->boot();
        $map->set('t', 1, new \stdClass());
        $t->assertTrue($map->has('t', 1));
        $t->assertFalse($map->has('t', 2));
        $map->clear();
        $t->assertSame(0, $map->count());
        $t->assertFalse($map->has('t', 1));
        $map->shutdown();
    });
};
