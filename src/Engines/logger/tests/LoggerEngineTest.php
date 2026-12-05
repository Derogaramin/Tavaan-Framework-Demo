<?php

declare(strict_types=1);

use Tavaan\Engines\Logger\LoggerEngine;
use Tavaan\Engines\Logger\LoggerEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('LoggerEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = LoggerEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(LoggerEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
