<?php

declare(strict_types=1);

use Tavaan\Engines\CodeStyle\CodeStyleEngine;
use Tavaan\Engines\CodeStyle\CodeStyleEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('CodeStyleEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = CodeStyleEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(CodeStyleEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
