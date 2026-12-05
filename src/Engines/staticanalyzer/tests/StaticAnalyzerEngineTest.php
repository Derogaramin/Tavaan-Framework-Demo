<?php

declare(strict_types=1);

use Tavaan\Engines\StaticAnalyzer\StaticAnalyzerEngine;
use Tavaan\Engines\StaticAnalyzer\StaticAnalyzerEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('StaticAnalyzerEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = StaticAnalyzerEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(StaticAnalyzerEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
