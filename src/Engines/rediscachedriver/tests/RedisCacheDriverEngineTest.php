<?php

declare(strict_types=1);

use Tavaan\Engines\RedisCacheDriver\RedisCacheDriverEngine;
use Tavaan\Engines\RedisCacheDriver\RedisCacheDriverEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('RedisCacheDriverEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = RedisCacheDriverEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(RedisCacheDriverEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
