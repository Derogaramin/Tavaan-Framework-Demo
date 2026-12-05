<?php

declare(strict_types=1);

use Tavaan\Engines\Xml\XmlEngine;
use Tavaan\Engines\Xml\XmlEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('XmlEngine چرخهٔ عمر + مانیفست (مهاجرت‌شده)', function () use ($t): void {
        $e = XmlEngineFactory::create();
        $e->register();
        $e->boot();
        $t->assertTrue($e->isHealthy());
        $t->assertSame('engine.xml', $e->manifest()->id);
        $t->assertSame('اکس‌ام‌ال', $e->manifest()->persianName);
        $e->shutdown();
    });
};
