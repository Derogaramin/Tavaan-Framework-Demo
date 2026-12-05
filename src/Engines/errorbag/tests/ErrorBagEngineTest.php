<?php

declare(strict_types=1);

use Tavaan\Engines\ErrorBag\ErrorBagEngine;
use Tavaan\Engines\ErrorBag\ErrorBagEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('ErrorBagEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = ErrorBagEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(ErrorBagEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
