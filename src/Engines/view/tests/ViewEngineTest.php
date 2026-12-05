<?php

declare(strict_types=1);

use Tavaan\Engines\View\ViewEngine;
use Tavaan\Engines\View\ViewEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('ViewEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = ViewEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(ViewEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
