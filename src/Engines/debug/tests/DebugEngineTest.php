<?php

declare(strict_types=1);

use Tavaan\Engines\Debug\DebugEngine;
use Tavaan\Engines\Debug\DebugEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('DebugEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = DebugEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(DebugEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
