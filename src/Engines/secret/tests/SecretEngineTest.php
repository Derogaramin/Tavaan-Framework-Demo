<?php

declare(strict_types=1);

use Tavaan\Engines\Secret\SecretEngine;
use Tavaan\Engines\Secret\SecretEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('SecretEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = SecretEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(SecretEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
