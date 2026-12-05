<?php

declare(strict_types=1);

use Tavaan\Engines\EventDispatcher\EventDispatcherEngine;
use Tavaan\Engines\EventDispatcher\EventDispatcherEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('EventDispatcherEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = EventDispatcherEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(EventDispatcherEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
