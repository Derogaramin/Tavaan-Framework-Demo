<?php

declare(strict_types=1);

use Tavaan\Engines\ConnectionPool\ConnectionPoolEngine;
use Tavaan\Engines\ConnectionPool\ConnectionPoolEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('ConnectionPoolEngine مانیفست + کارخانه واقعی (مهاجرت‌شده)', function () use ($t): void {
        $e = ConnectionPoolEngineFactory::create();
        $t->assertInstanceOf(ConnectionPoolEngine::class, $e);
        $m = $e->manifest();
        $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
        $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        $t->assertSame('engine.connection-pool', $m->id);
    });
};
