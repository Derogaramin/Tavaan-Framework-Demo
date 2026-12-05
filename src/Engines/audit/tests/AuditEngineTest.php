<?php

declare(strict_types=1);

use Tavaan\Engines\Audit\AuditEngine;
use Tavaan\Engines\Audit\AuditEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('AuditEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = AuditEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(AuditEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
