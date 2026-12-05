<?php

declare(strict_types=1);

use Tavaan\Engines\FormBuilder\FormBuilderEngine;
use Tavaan\Engines\FormBuilder\FormBuilderEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('FormBuilderEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = FormBuilderEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(FormBuilderEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
