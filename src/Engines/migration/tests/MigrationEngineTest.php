<?php

declare(strict_types=1);

use Tavaan\Engines\Migration\MigrationEngine;
use Tavaan\Engines\Migration\MigrationEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('MigrationEngine مانیفست + کارخانه واقعی (مهاجرت‌شده)', function () use ($t): void {
        $e = MigrationEngineFactory::create();
        $t->assertInstanceOf(MigrationEngine::class, $e);
        $m = $e->manifest();
        $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
        $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        $t->assertSame('engine.migration', $m->id);
    });
};
