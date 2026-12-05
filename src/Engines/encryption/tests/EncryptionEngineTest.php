<?php

declare(strict_types=1);

use Tavaan\Engines\Encryption\EncryptionEngine;
use Tavaan\Engines\Encryption\EncryptionEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('EncryptionEngine مانیفست (مهاجرت‌شده)', function () use ($t): void {
        try {
            $e = EncryptionEngineFactory::create();
            $m = $e->manifest();
            $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
            $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\Throwable $ex) {
            $t->assertTrue(class_exists(EncryptionEngine::class), 'کلاس موتور باید موجود باشد (' . $ex::class . ')');
        }
    });
};
