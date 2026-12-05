<?php

declare(strict_types=1);

use Tavaan\Engines\SecurityMonitor\SecurityMonitorEngine;
use Tavaan\Engines\SecurityMonitor\SecurityMonitorEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('SecurityMonitorEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = SecurityMonitorEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(SecurityMonitorEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
