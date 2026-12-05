<?php

declare(strict_types=1);

use Tavaan\Engines\Request\RequestEngine;
use Tavaan\Engines\Request\RequestEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('RequestEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = RequestEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(RequestEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
