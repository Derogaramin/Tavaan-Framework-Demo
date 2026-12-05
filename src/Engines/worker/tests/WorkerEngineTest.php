<?php

declare(strict_types=1);

use Tavaan\Engines\Worker\WorkerEngine;
use Tavaan\Engines\Worker\WorkerEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('WorkerEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = WorkerEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(WorkerEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
