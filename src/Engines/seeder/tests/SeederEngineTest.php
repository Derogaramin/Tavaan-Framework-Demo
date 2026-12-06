<?php

declare(strict_types=1);

use Tavaan\Engines\Seeder\SeederEngine;
use Tavaan\Engines\Seeder\SeederEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('SeederEngine مانیفست + کارخانه واقعی (مهاجرت‌شده)', function () use ($t): void {
        $e = SeederEngineFactory::create();
        $t->assertInstanceOf(SeederEngine::class, $e);
        $m = $e->manifest();
        $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
        $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        $t->assertSame('engine.seeder', $m->id);
    });
};
