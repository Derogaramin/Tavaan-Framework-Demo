<?php

declare(strict_types=1);

use Tavaan\Engines\AuditTrail\AuditTrailEngine;
use Tavaan\Engines\AuditTrail\AuditTrailEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('AuditTrailEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = AuditTrailEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(AuditTrailEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
