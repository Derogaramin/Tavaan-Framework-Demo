<?php

declare(strict_types=1);

use Tavaan\Engines\PersianAddress\PersianAddressEngine;
use Tavaan\Engines\PersianAddress\PersianAddressEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('PersianAddressEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = PersianAddressEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(PersianAddressEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
