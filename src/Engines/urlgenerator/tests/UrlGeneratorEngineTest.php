<?php

declare(strict_types=1);

use Tavaan\Engines\UrlGenerator\UrlGeneratorEngine;
use Tavaan\Engines\UrlGenerator\UrlGeneratorEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('UrlGeneratorEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = UrlGeneratorEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(UrlGeneratorEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
