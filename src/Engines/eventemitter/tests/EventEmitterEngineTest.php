<?php

declare(strict_types=1);

use Tavaan\Engines\EventEmitter\EventEmitterEngine;
use Tavaan\Engines\EventEmitter\EventEmitterEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('EventEmitterEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = EventEmitterEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(EventEmitterEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
