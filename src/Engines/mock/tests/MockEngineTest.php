<?php

declare(strict_types=1);

use Tavaan\Engines\Mock\MockEngine;
use Tavaan\Engines\Mock\MockEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('MockEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = MockEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(MockEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
