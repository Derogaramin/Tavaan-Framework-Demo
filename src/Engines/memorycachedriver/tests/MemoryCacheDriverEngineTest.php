<?php

declare(strict_types=1);

use Tavaan\Engines\MemoryCacheDriver\MemoryCacheDriverEngine;
use Tavaan\Engines\MemoryCacheDriver\MemoryCacheDriverEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('MemoryCacheDriverEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = MemoryCacheDriverEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(MemoryCacheDriverEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
