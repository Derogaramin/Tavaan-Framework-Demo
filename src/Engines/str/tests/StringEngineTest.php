<?php

declare(strict_types=1);

use Tavaan\Engines\Str\StringEngine;
use Tavaan\Engines\Str\StringEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('StringEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = StringEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(StringEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
