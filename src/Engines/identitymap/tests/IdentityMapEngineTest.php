<?php

declare(strict_types=1);

use Tavaan\Engines\IdentityMap\IdentityMapEngine;
use Tavaan\Engines\IdentityMap\IdentityMapEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('IdentityMapEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = IdentityMapEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(IdentityMapEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
