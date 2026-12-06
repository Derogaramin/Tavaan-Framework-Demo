<?php

declare(strict_types=1);

use Tavaan\Engines\ValueObject\ValueObjectEngine;
use Tavaan\Engines\ValueObject\ValueObjectEngineFactory;
use Tavaan\Tests\TestRunner;

class VoPoint
{
    public function __construct(public readonly int $x, public readonly int $y)
    {
    }
}

class VoAge
{
    public function __construct(public readonly int $value)
    {
        if ($value < 0) {
            throw new \InvalidArgumentException('سن منفی نامعتبر است — negative age');
        }
    }
}

return static function (TestRunner $t): void {
    $t->run('ValueObjectEngine مانیفست + کارخانه واقعی', function () use ($t): void {
        $e = ValueObjectEngineFactory::create();
        $t->assertInstanceOf(ValueObjectEngine::class, $e);
        $m = $e->manifest();
        $t->assertSame('engine.value-object', $m->id);
        $t->assertSame([], $m->dependsOn);
        $booted = new ValueObjectEngine();
        $booted->register();
        $booted->boot();
        $t->assertTrue($booted->isHealthy(), 'isHealthy باید هش ۶۴hex را تأیید کند');
    });

    $t->run('ValueObject hash مستقل از ترتیب کلیدهاست', function () use ($t): void {
        $vo = new ValueObjectEngine();
        $a = $vo->hash(['b' => 2, 'a' => 1, 'nested' => ['y' => 2, 'x' => 1]]);
        $b = $vo->hash(['a' => 1, 'b' => 2, 'nested' => ['x' => 1, 'y' => 2]]);
        $t->assertSame($a, $b, 'هش باید بدون توجه به ترتیب یکسان باشد');
        $t->assertSame(64, strlen($a), 'هش sha256 باید ۶۴ کاراکتر باشد');
    });

    $t->run('ValueObject equalsFrozen برابری اشیای مقدار را سنجد', function () use ($t): void {
        $vo = new ValueObjectEngine();
        $p1 = new VoPoint(1, 2);
        $p2 = new VoPoint(1, 2);
        $p3 = new VoPoint(3, 4);
        $t->assertTrue($vo->equalsFrozen($p1, $p2), 'دو VO با مقادیر برابر باید برابر باشند');
        $t->assertFalse($vo->equalsFrozen($p1, $p3), 'دو VO با مقادیر متفاوت نباید برابر باشند');
    });

    $t->run('ValueObject freezeClass اعتبارسنجی سازندهٔ VO را اجرا می‌کند', function () use ($t): void {
        $vo = new ValueObjectEngine();
        $ok = $vo->freezeClass(VoAge::class, [5]);
        $t->assertInstanceOf(VoAge::class, $ok);
        $t->assertSame(5, $ok->value);
        $t->expectException(\InvalidArgumentException::class, static fn (): mixed => $vo->freezeClass(VoAge::class, [-1]), 'مقدار نامعتبر باید استثنای سازنده را پرتاب کند (نه Error خام)');
    });
};
