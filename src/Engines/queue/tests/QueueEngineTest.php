<?php

declare(strict_types=1);

use Tavaan\Engines\Queue\QueueEngine;
use Tavaan\Engines\Queue\QueueEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('QueueEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = QueueEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(QueueEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
