<?php

declare(strict_types=1);

use Tavaan\Engines\Uuid\UuidEngine;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('UuidEngine v4 معتبر و چرخهٔ عمر رعایت می‌شود', function () use ($t): void {
        $u = new UuidEngine();
        $u->register();
        $u->boot();
        $id = $u->v4();
        $t->assertTrue($u->isValid($id));
        $t->assertSame('engine.uuid', $u->manifest()->id);
        $t->assertSame('شناسهٔ یکتا', $u->manifest()->persianName);
        $u->shutdown();
    });

    $t->run('UuidEngine isValid روی uuid نامعتبر false می‌دهد', function () use ($t): void {
        $u = new UuidEngine();
        $t->assertFalse($u->isValid('not-a-uuid'));
        $t->assertTrue($u->isValid('550e8400-e29b-41d4-a716-446655440000'));
    });
};
