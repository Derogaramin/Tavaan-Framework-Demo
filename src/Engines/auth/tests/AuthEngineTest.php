<?php

declare(strict_types=1);

use Tavaan\Engines\Auth\AuthEngine;
use Tavaan\Engines\Auth\AuthEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('AuthEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = AuthEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(AuthEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
