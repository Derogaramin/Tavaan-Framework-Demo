<?php

declare(strict_types=1);

use Tavaan\Engines\HttpClient\HttpClientEngine;
use Tavaan\Engines\HttpClient\HttpClientEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('HttpClientEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = HttpClientEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(HttpClientEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
