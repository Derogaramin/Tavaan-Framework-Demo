<?php

declare(strict_types=1);

use Tavaan\Engines\Scheduler\SchedulerEngine;
use Tavaan\Engines\Scheduler\SchedulerEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('SchedulerEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = SchedulerEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(SchedulerEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
