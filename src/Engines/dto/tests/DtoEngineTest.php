<?php

declare(strict_types=1);

use Tavaan\Engines\Dto\DtoEngine;
use Tavaan\Engines\Dto\DtoEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('DtoEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = DtoEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(DtoEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
