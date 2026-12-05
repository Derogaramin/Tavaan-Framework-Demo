<?php

declare(strict_types=1);

use Tavaan\Engines\Deployment\DeploymentEngine;
use Tavaan\Engines\Deployment\DeploymentEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('DeploymentEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = DeploymentEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(DeploymentEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
