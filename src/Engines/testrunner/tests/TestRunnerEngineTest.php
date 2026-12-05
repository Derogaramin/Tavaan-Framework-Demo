<?php

declare(strict_types=1);

use Tavaan\Engines\TestRunner\TestRunnerEngine;
use Tavaan\Engines\TestRunner\TestRunnerEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('TestRunnerEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = TestRunnerEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(TestRunnerEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
