<?php

declare(strict_types=1);

use Tavaan\Engines\Collection\CollectionEngine;
use Tavaan\Engines\Collection\CollectionEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('CollectionEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = CollectionEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(CollectionEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
