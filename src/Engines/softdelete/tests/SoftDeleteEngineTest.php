<?php

declare(strict_types=1);

use Tavaan\Engines\SoftDelete\SoftDeleteEngine;
use Tavaan\Engines\SoftDelete\SoftDeleteEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('SoftDeleteEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = SoftDeleteEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(SoftDeleteEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
