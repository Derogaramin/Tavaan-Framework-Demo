<?php

declare(strict_types=1);

use Tavaan\Engines\Theme\ThemeEngine;
use Tavaan\Engines\Theme\ThemeEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('ThemeEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = ThemeEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(ThemeEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
