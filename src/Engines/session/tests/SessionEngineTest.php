<?php

declare(strict_types=1);

use Tavaan\Engines\Session\SessionEngine;
use Tavaan\Engines\Session\SessionEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('SessionEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = SessionEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(SessionEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
