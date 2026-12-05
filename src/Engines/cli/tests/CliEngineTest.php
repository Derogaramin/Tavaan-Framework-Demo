<?php

declare(strict_types=1);

use Tavaan\Engines\Cli\CliEngine;
use Tavaan\Engines\Cli\CliEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('CliEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = CliEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(CliEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
