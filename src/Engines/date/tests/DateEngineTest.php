<?php

declare(strict_types=1);

use Tavaan\Engines\Date\DateEngine;
use Tavaan\Engines\Date\DateEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('DateEngine چرخهٔ عمر + مانیفست (مهاجرت‌شده)', function () use ($t): void {
        $e = DateEngineFactory::create();
        $e->register();
        $e->boot();
        $t->assertTrue($e->isHealthy());
        $t->assertSame('engine.date', $e->manifest()->id);
        $t->assertSame('تاریخ', $e->manifest()->persianName);
        $e->shutdown();
    });
};
