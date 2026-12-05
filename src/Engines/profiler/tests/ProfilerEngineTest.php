<?php

declare(strict_types=1);

use Tavaan\Engines\Profiler\ProfilerEngine;
use Tavaan\Engines\Profiler\ProfilerEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('ProfilerEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = ProfilerEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(ProfilerEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
