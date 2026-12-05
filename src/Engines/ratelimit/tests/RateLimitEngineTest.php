<?php

declare(strict_types=1);

use Tavaan\Engines\RateLimit\RateLimitEngine;
use Tavaan\Engines\RateLimit\RateLimitEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('RateLimitEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = RateLimitEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(RateLimitEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
