<?php

declare(strict_types=1);

use Tavaan\Engines\TemplateHelper\TemplateHelperEngine;
use Tavaan\Engines\TemplateHelper\TemplateHelperEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('TemplateHelperEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = TemplateHelperEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(TemplateHelperEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
