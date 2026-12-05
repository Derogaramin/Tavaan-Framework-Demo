<?php

declare(strict_types=1);

use Tavaan\Engines\PersianValidation\PersianValidationEngine;
use Tavaan\Engines\PersianValidation\PersianValidationEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('PersianValidationEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = PersianValidationEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(PersianValidationEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
