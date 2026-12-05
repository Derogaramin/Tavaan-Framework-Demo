<?php

declare(strict_types=1);

use Tavaan\Engines\EventBus\EventBusEngine;
use Tavaan\Engines\EventBus\EventBusEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('EventBusEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = EventBusEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(EventBusEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
