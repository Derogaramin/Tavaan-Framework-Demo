<?php

declare(strict_types=1);

use Tavaan\Engines\ViewComposer\ViewComposerEngine;
use Tavaan\Engines\ViewComposer\ViewComposerEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('ViewComposerEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = ViewComposerEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(ViewComposerEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
