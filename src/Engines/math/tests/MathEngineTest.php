<?php

declare(strict_types=1);

use Tavaan\Engines\Math\MathEngine;
use Tavaan\Engines\Math\MathEngineFactory;
use Tavaan\Engines\Math\MathStats;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('MathEngine چرخهٔ عمر + مانیفست', function () use ($t): void {
        $m = MathEngineFactory::create();
        $m->register();
        $m->boot();
        $t->assertTrue($m->isHealthy());
        $t->assertSame('engine.math', $m->manifest()->id);
        $t->assertSame('ریاضیات', $m->manifest()->persianName);
        $m->shutdown();
    });

    $t->run('MathEngine: sum/average/clamp', function () use ($t): void {
        $t->assertSame(6, MathEngine::sum([1, 2, 3]));
        $t->assertSame(2.0, MathEngine::average([1, 2, 3]));
        $t->assertSame(0.0, MathEngine::average([]), 'میانگین خالی بدون تقسیم بر صفر');
        $t->assertSame([0, 5, 10], MathEngine::clampAll([-1, 5, 11], 0, 10));
        $t->assertSame(5, MathEngine::clamp(15, 0, 5));
    });

    $t->run('MathEngine: MathStats از مجموعه', function () use ($t): void {
        $stats = MathStats::from([2, 4, 6, 8]);
        $t->assertSame(4, $stats->count);
        $t->assertSame(20, $stats->sum);
        $t->assertSame(5.0, $stats->average);
        $t->assertSame(2, $stats->min);
        $t->assertSame(8, $stats->max);
        $empty = MathStats::from([]);
        $t->assertSame(0, $empty->count);
        $t->assertTrue($empty->min === null);
    });
};
