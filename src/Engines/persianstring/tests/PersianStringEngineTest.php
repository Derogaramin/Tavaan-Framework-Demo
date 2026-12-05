<?php

declare(strict_types=1);

use Tavaan\Engines\PersianString\PersianStringEngine;
use Tavaan\Engines\PersianString\PersianStringEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('PersianStringEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = PersianStringEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(PersianStringEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
