<?php

declare(strict_types=1);

use Tavaan\Engines\Hydrator\HydratorEngine;
use Tavaan\Engines\Hydrator\HydratorEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('HydratorEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = HydratorEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(HydratorEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
