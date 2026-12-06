<?php

declare(strict_types=1);

use Tavaan\Engines\Database\DatabaseEngine;
use Tavaan\Engines\Database\DatabaseEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('DatabaseEngine مانیفست + کارخانه واقعی (مهاجرت‌شده)', function () use ($t): void {
        $e = DatabaseEngineFactory::create();
        $t->assertInstanceOf(DatabaseEngine::class, $e);
        $m = $e->manifest();
        $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
        $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        $t->assertSame('engine.database', $m->id);
    });
};
