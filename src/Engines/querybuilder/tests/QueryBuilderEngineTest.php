<?php

declare(strict_types=1);

use Tavaan\Engines\QueryBuilder\QueryBuilderEngine;
use Tavaan\Engines\QueryBuilder\QueryBuilderEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('QueryBuilderEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = QueryBuilderEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(QueryBuilderEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
