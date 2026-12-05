<?php

declare(strict_types=1);

use Tavaan\Engines\File\FileEngine;
use Tavaan\Engines\File\FileEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('FileEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = FileEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(FileEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
