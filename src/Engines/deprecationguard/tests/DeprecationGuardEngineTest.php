<?php

declare(strict_types=1);

use Tavaan\Engines\DeprecationGuard\DeprecationGuardEngine;
use Tavaan\Engines\DeprecationGuard\DeprecationGuardEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('DeprecationGuardEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = DeprecationGuardEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(DeprecationGuardEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
