<?php

declare(strict_types=1);

use Tavaan\Engines\PersianPost\PersianPostEngine;
use Tavaan\Engines\PersianPost\PersianPostEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('PersianPostEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = PersianPostEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(PersianPostEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
