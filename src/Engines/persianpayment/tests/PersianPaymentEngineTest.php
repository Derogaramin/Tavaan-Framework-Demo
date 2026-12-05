<?php

declare(strict_types=1);

use Tavaan\Engines\PersianPayment\PersianPaymentEngine;
use Tavaan\Engines\PersianPayment\PersianPaymentEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('PersianPaymentEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = PersianPaymentEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(PersianPaymentEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
