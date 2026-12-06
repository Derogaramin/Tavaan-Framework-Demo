<?php

declare(strict_types=1);

use Tavaan\Engines\Repository\RepositoryEngine;
use Tavaan\Engines\Repository\RepositoryEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('RepositoryEngine مانیفست + کارخانه واقعی (مهاجرت‌شده)', function () use ($t): void {
        $e = RepositoryEngineFactory::create();
        $t->assertInstanceOf(RepositoryEngine::class, $e);
        $m = $e->manifest();
        $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
        $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        $t->assertSame('engine.repository', $m->id);
    });
};
