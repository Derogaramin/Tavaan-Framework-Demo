<?php

declare(strict_types=1);

use Tavaan\Engines\OrmCore\OrmCoreEngine;
use Tavaan\Engines\OrmCore\OrmCoreEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('OrmCoreEngine مانیفست + کارخانه واقعی (مهاجرت‌شده)', function () use ($t): void {
        $e = OrmCoreEngineFactory::create();
        $t->assertInstanceOf(OrmCoreEngine::class, $e);
        $m = $e->manifest();
        $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
        $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        $t->assertSame('engine.orm-core', $m->id);
    });
};
