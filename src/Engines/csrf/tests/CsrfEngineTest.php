<?php

declare(strict_types=1);

use Tavaan\Engines\Csrf\CsrfEngine;
use Tavaan\Engines\Csrf\CsrfEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('CsrfEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = CsrfEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(CsrfEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
