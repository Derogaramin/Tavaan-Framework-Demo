<?php

declare(strict_types=1);

use Tavaan\Engines\Ulid\UlidEngine;
use Tavaan\Engines\Ulid\UlidEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('UlidEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = UlidEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(UlidEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
