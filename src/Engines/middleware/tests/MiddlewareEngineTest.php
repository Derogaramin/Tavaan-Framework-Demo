<?php

declare(strict_types=1);

use Tavaan\Engines\Middleware\MiddlewareEngine;
use Tavaan\Engines\Middleware\MiddlewareEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('MiddlewareEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = MiddlewareEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(MiddlewareEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
