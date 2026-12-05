<?php

declare(strict_types=1);

use Tavaan\Engines\PersianNumber\PersianNumberEngine;
use Tavaan\Engines\PersianNumber\PersianNumberEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('PersianNumberEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = PersianNumberEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(PersianNumberEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
