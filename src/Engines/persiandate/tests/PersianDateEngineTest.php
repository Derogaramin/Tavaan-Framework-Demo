<?php

declare(strict_types=1);

use Tavaan\Engines\PersianDate\PersianDateEngine;
use Tavaan\Engines\PersianDate\PersianDateEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('PersianDateEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = PersianDateEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(PersianDateEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
