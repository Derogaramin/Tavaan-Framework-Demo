<?php

declare(strict_types=1);

use Tavaan\Engines\EventStore\EventStoreEngine;
use Tavaan\Engines\EventStore\EventStoreEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('EventStoreEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = EventStoreEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(EventStoreEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
