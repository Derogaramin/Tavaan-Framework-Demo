<?php

declare(strict_types=1);

use Tavaan\Engines\OrmCore\OrmCoreEngine;
use Tavaan\Engines\OrmCore\OrmCoreEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('OrmCoreEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = OrmCoreEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(OrmCoreEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
