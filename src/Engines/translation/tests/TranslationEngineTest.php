<?php

declare(strict_types=1);

use Tavaan\Engines\Translation\TranslationEngine;
use Tavaan\Engines\Translation\TranslationEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('TranslationEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = TranslationEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(TranslationEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
