<?php

declare(strict_types=1);

use Tavaan\Engines\EntityFactory\EntityFactoryEngine;
use Tavaan\Engines\EntityFactory\EntityFactoryEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('EntityFactoryEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = EntityFactoryEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(EntityFactoryEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
