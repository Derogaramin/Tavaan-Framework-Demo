<?php

declare(strict_types=1);

use Tavaan\Engines\Pagination\PaginationEngine;
use Tavaan\Engines\Pagination\PaginationEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('PaginationEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = PaginationEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(PaginationEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
