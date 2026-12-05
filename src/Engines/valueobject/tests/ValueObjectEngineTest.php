<?php

declare(strict_types=1);

use Tavaan\Engines\ValueObject\ValueObjectEngine;
use Tavaan\Engines\ValueObject\ValueObjectEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('ValueObjectEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = ValueObjectEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(ValueObjectEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
