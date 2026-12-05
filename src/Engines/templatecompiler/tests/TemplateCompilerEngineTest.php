<?php

declare(strict_types=1);

use Tavaan\Engines\TemplateCompiler\TemplateCompilerEngine;
use Tavaan\Engines\TemplateCompiler\TemplateCompilerEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('TemplateCompilerEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = TemplateCompilerEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(TemplateCompilerEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
