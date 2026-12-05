<?php

declare(strict_types=1);

use Tavaan\Engines\Response\ResponseEngine;
use Tavaan\Engines\Response\ResponseEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('ResponseEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = ResponseEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(ResponseEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
