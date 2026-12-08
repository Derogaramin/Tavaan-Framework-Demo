<?php

declare(strict_types=1);

use Tavaan\Engines\ErrorBag\ErrorBagEngine;
use Tavaan\Engines\ErrorBag\ErrorBagEngineFactory;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور ErrorBag (موتور ۱۱۸، گروه ۷a).
 *
 * JsonSerializable (Response::json($bag))؛ first/only/isEmpty؛ fieldCount؛ snapshot
 * تغییرناپذیر؛ clear بازنشانی. dependsOn [].
 */
return static function (TestRunner $t): void {
    $t->run('ErrorBag factory بدون TypeError سازنده می‌سازد', function () use ($t): void {
        $e = ErrorBagEngineFactory::create();
        $t->assertInstanceOf(ErrorBagEngine::class, $e);
        $t->assertSame('engine.error-bag', $e->manifest()->id);
    });

    // انباشت به تفکیک فیلد.
    $t->run('ErrorBag انباشت به تفکیک فیلد', function () use ($t): void {
        $bag = new ErrorBagEngine();
        $bag->add('name', 'کوتاه');
        $bag->add('name', 'الزامی');
        $bag->add('email', 'نامعتبر');
        $t->assertSame(3, $bag->count());
        $t->assertSame(2, $bag->fieldCount(), 'دو فیلد');
        $t->assertSame(['کوتاه', 'الزامی'], $bag->forField('name'));
        $t->assertSame('کوتاه', $bag->first('name'));
        $t->assertNull($bag->first('missing'));
    });

    // merge.
    $t->run('ErrorBag merge ترکیب می‌کند', function () use ($t): void {
        $a = new ErrorBagEngine();
        $a->add('x', 'e1');
        $b = new ErrorBagEngine();
        $b->add('x', 'e2');
        $b->add('y', 'e3');
        $a->merge($b);
        $t->assertSame(3, $a->count());
        $t->assertSame(['e1', 'e2'], $a->forField('x'));
    });

    // isEmpty/only.
    $t->run('ErrorBag isEmpty/only', function () use ($t): void {
        $bag = new ErrorBagEngine();
        $t->assertTrue($bag->isEmpty());
        $bag->add('a', '1');
        $bag->add('b', '2');
        $t->assertFalse($bag->isEmpty());
        $t->assertSame(['a' => ['1']], $bag->only(['a']));
    });

    // JsonSerializable round-trip.
    $t->run('ErrorBag JsonSerializable round-trip via json_encode', function () use ($t): void {
        $bag = new ErrorBagEngine();
        $bag->add('name', 'الزامی');
        $bag->add('email', 'نامعتبر');
        $json = json_encode($bag, \JSON_UNESCAPED_UNICODE);
        $t->assertSame('{"name":["الزامی"],"email":["نامعتبر"]}', $json);
        $back = json_decode($json, true);
        $t->assertSame(['الزامی'], $back['name']);
    });

    // snapshot تغییرناپذیر.
    $t->run('ErrorBag snapshot تغییرناپذیر است', function () use ($t): void {
        $bag = new ErrorBagEngine();
        $bag->add('x', 'e1');
        $snap = $bag->snapshot();
        $bag->add('x', 'e2');
        $t->assertSame(['e1'], $snap->forField('x'), 'snapshot باید قبل از افزودن دوم باشد');
        $t->assertSame(1, $snap->count);
        $t->assertSame('e1', $snap->first('x'));
        $t->assertFalse($snap->isEmpty());
    });

    // clear بازنشانی.
    $t->run('ErrorBag clear بازنشانی می‌کند', function () use ($t): void {
        $bag = new ErrorBagEngine();
        $bag->add('x', 'e');
        $bag->clear();
        $t->assertTrue($bag->isEmpty());
        $t->assertSame(0, $bag->count());
    });
};
