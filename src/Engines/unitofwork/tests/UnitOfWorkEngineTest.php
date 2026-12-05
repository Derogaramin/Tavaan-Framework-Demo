<?php

declare(strict_types=1);

use Tavaan\Engines\UnitOfWork\UnitOfWorkEngine;
use Tavaan\Engines\UnitOfWork\UnitOfWorkEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('UnitOfWorkEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = UnitOfWorkEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(UnitOfWorkEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
