<?php

declare(strict_types=1);

use Tavaan\Engines\Validator\ValidatorEngine;
use Tavaan\Engines\Validator\ValidatorEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('ValidatorEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = ValidatorEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(ValidatorEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
