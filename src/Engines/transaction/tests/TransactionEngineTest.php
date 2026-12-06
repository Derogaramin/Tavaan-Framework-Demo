<?php

declare(strict_types=1);

use Tavaan\Engines\Transaction\TransactionEngine;
use Tavaan\Engines\Transaction\TransactionEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('TransactionEngine مانیفست + کارخانه واقعی (مهاجرت‌شده)', function () use ($t): void {
        $e = TransactionEngineFactory::create();
        $t->assertInstanceOf(TransactionEngine::class, $e);
        $m = $e->manifest();
        $t->assertTrue($m->id !== '', 'manifest id نباید خالی باشد');
        $t->assertTrue($m->persianName !== '', 'manifest persianName نباید خالی باشد');
        $t->assertSame('engine.transaction', $m->id);
    });
};
