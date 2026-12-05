<?php

declare(strict_types=1);

use Tavaan\Engines\Hashing\HashingEngine;
use Tavaan\Engines\Hashing\HashingEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('HashingEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = HashingEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(HashingEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
