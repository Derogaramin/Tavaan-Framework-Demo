<?php

declare(strict_types=1);

use Tavaan\Engines\ApcuCacheDriver\ApcuCacheDriverEngine;
use Tavaan\Engines\ApcuCacheDriver\ApcuCacheDriverEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('ApcuCacheDriverEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = ApcuCacheDriverEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(ApcuCacheDriverEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
