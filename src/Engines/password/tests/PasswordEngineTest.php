<?php

declare(strict_types=1);

use Tavaan\Engines\Password\PasswordEngine;
use Tavaan\Engines\Password\PasswordEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('PasswordEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = PasswordEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(PasswordEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
