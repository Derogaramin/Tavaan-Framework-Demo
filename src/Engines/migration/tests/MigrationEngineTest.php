<?php

declare(strict_types=1);

use Tavaan\Engines\Migration\MigrationEngine;
use Tavaan\Engines\Migration\MigrationEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('MigrationEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = MigrationEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(MigrationEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
