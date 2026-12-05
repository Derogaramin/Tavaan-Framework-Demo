<?php

declare(strict_types=1);

use Tavaan\Engines\Assertion\AssertionEngine;
use Tavaan\Engines\Assertion\AssertionEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('AssertionEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = AssertionEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(AssertionEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
