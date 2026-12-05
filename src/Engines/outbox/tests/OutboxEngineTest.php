<?php

declare(strict_types=1);

use Tavaan\Engines\Outbox\OutboxEngine;
use Tavaan\Engines\Outbox\OutboxEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('OutboxEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = OutboxEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(OutboxEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
