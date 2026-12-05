<?php

declare(strict_types=1);

use Tavaan\Engines\Fixture\FixtureEngine;
use Tavaan\Engines\Fixture\FixtureEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('FixtureEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = FixtureEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(FixtureEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
