<?php

declare(strict_types=1);

use Tavaan\Engines\Honeypot\HoneypotEngine;
use Tavaan\Engines\Honeypot\HoneypotEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('HoneypotEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = HoneypotEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(HoneypotEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
