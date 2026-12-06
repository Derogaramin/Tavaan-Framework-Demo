<?php

declare(strict_types=1);

use Tavaan\Engines\SchemaBuilder\SchemaBuilderEngine;
use Tavaan\Engines\SchemaBuilder\SchemaBuilderEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('SchemaBuilderEngine مانیفست + کارخانه واقعی (مهاجرت‌شده)', function () use ($t): void {
        $e = SchemaBuilderEngineFactory::create();
        $t->assertInstanceOf(SchemaBuilderEngine::class, $e);
        $m = $e->manifest();
        $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
        $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        $t->assertSame('engine.schema-builder', $m->id);
    });
};
