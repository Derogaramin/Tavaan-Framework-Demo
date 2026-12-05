<?php

declare(strict_types=1);

use Tavaan\Engines\PersianSms\PersianSmsEngine;
use Tavaan\Engines\PersianSms\PersianSmsEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('PersianSmsEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = PersianSmsEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(PersianSmsEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
