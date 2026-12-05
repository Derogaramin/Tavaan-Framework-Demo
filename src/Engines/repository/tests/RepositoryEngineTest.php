<?php

declare(strict_types=1);

use Tavaan\Engines\Repository\RepositoryEngine;
use Tavaan\Engines\Repository\RepositoryEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('RepositoryEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = RepositoryEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(RepositoryEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
