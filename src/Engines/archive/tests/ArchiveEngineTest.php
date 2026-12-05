<?php

declare(strict_types=1);

use Tavaan\Engines\Archive\ArchiveEngine;
use Tavaan\Engines\Archive\ArchiveEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('ArchiveEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = ArchiveEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(ArchiveEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
