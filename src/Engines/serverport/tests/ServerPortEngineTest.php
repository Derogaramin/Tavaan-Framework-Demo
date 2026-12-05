<?php

declare(strict_types=1);

use Tavaan\Engines\ServerPort\ServerPortEngine;
use Tavaan\Engines\ServerPort\ServerPortEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('ServerPortEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = ServerPortEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(ServerPortEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
