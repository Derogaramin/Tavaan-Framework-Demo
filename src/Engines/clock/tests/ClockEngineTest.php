<?php

declare(strict_types=1);

use Tavaan\Engines\Clock\ClockEngine;
use Tavaan\Engines\Clock\ClockEngineFactory;
use Tavaan\Engines\Clock\ClockSnapshot;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('ClockEngine چرخهٔ عمر + مانیفست', function () use ($t): void {
        $c = ClockEngineFactory::create();
        $c->register();
        $c->boot();
        $t->assertTrue($c->isHealthy());
        $t->assertSame('engine.clock', $c->manifest()->id);
        $t->assertSame('ساعت', $c->manifest()->persianName);
        $c->shutdown();
    });

    $t->run('ClockEngine: now/timestamp و freeze/unfreeze', function () use ($t): void {
        $c = new ClockEngine();
        $c->register();
        $c->boot();
        $t->assertFalse($c->isFrozen());
        $c->freezeAt(new \DateTimeImmutable('2026-01-01T00:00:00', new \DateTimeZone('UTC')));
        $t->assertTrue($c->isFrozen());
        $t->assertSame('2026-01-01', $c->now()->format('Y-m-d'));
        $c->unfreeze();
        $t->assertFalse($c->isFrozen());
    });

    $t->run('ClockEngine: ClockSnapshot از زمان قفل‌شده', function () use ($t): void {
        $c = new ClockEngine();
        $c->freezeAt(new \DateTimeImmutable('2025-06-15T12:00:00', new \DateTimeZone('UTC')));
        $snap = ClockSnapshot::from($c);
        $t->assertTrue($snap->timestamp > 0);
        $t->assertTrue(str_contains($snap->iso, '2025-06-15'));
    });

    $t->run('ClockEngine: تغییر منطقهٔ زمانی', function () use ($t): void {
        $c = new ClockEngine();
        $c->useTimezone('UTC');
        $c->freezeAt(new \DateTimeImmutable('2025-01-01T00:00:00', new \DateTimeZone('UTC')));
        $t->assertSame('2025-01-01', $c->now()->format('Y-m-d'));
    });
};
