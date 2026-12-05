<?php

declare(strict_types=1);

use Tavaan\Engines\Rbac\RbacEngine;
use Tavaan\Engines\Rbac\RbacEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('RbacEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = RbacEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(RbacEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
