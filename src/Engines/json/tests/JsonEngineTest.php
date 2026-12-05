<?php

declare(strict_types=1);

use Tavaan\Engines\Json\JsonEngine;
use Tavaan\Engines\Json\JsonEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('JsonEngine چرخهٔ عمر + مانیفست (مهاجرت‌شده)', function () use ($t): void {
        $e = JsonEngineFactory::create();
        $e->register();
        $e->boot();
        $t->assertTrue($e->isHealthy());
        $t->assertSame('engine.json', $e->manifest()->id);
        $t->assertSame('جیسون', $e->manifest()->persianName);
        $e->shutdown();
    });
};
