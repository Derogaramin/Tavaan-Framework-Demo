<?php

declare(strict_types=1);

use Tavaan\Engines\Number\NumberEngine;
use Tavaan\Engines\Number\NumberEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('NumberEngine چرخهٔ عمر + مانیفست (مهاجرت‌شده)', function () use ($t): void {
        $e = NumberEngineFactory::create();
        $e->register();
        $e->boot();
        $t->assertTrue($e->isHealthy());
        $t->assertSame('engine.number', $e->manifest()->id);
        $t->assertSame('عدد', $e->manifest()->persianName);
        $e->shutdown();
    });
};
