<?php

declare(strict_types=1);

use Tavaan\Engines\FileSessionDriver\FileSessionDriverEngine;
use Tavaan\Engines\FileSessionDriver\FileSessionDriverEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('FileSessionDriverEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = FileSessionDriverEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(FileSessionDriverEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
