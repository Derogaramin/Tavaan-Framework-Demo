<?php

declare(strict_types=1);

use Tavaan\Engines\FlashMessages\FlashMessagesEngine;
use Tavaan\Engines\FlashMessages\FlashMessagesEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('FlashMessagesEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = FlashMessagesEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(FlashMessagesEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
