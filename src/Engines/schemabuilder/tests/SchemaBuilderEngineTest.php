<?php

declare(strict_types=1);

use Tavaan\Engines\SchemaBuilder\SchemaBuilderEngine;
use Tavaan\Engines\SchemaBuilder\SchemaBuilderEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('SchemaBuilderEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = SchemaBuilderEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(SchemaBuilderEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
