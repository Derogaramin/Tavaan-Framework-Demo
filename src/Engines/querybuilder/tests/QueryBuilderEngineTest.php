<?php

declare(strict_types=1);

use Tavaan\Engines\QueryBuilder\QueryBuilderEngine;
use Tavaan\Engines\QueryBuilder\QueryBuilderEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('QueryBuilderEngine مانیفست + کارخانه واقعی (مهاجرت‌شده)', function () use ($t): void {
        $e = QueryBuilderEngineFactory::create();
        $t->assertInstanceOf(QueryBuilderEngine::class, $e);
        $m = $e->manifest();
        $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
        $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        $t->assertSame('engine.query-builder', $m->id);
    });
};
