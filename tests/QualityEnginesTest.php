<?php

declare(strict_types=1);

use Tavaan\Engines\Debug\DebugEngine;
use Tavaan\Engines\EventEmitter\EventEmitterEngine;
use Tavaan\Engines\Profiler\ProfilerEngine;
use Tavaan\Engines\Deployment\DeploymentEngine;
use Tavaan\Engines\DomainEvent\DomainEventEngine;
use Tavaan\Engines\ValueObject\ValueObjectEngine;
use Tavaan\Engines\CodeStyle\CodeStyleEngine;
use Tavaan\Engines\DeprecationGuard\DeprecationGuardEngine;
use Tavaan\Engines\StaticAnalyzer\StaticAnalyzerEngine;
use Tavaan\Engines\Assertion\AssertionEngine;
use Tavaan\Engines\Fixture\FixtureEngine;
use Tavaan\Engines\Mock\MockEngine;
use Tavaan\Engines\TestRunner\TestRunnerEngine;
use Tavaan\Kernel\Boot;
use Tavaan\Tests\TestRunner;

/**
 * تست گام ۱۱ — Testing و Code Quality.
 * DoD: ابزارهای بومی تست/کیفیت، Test Runner بدون PHPUnit، Static Analyzer/Code Style، Deprecation Guard.
 */

return static function (TestRunner $t): void {
    // ۱) Test Runner بومی (DoD #۲)
    $t->run('موتور Test Runner بومی تست را اجرا و گزارش می‌کند', function () use ($t): void {
        $r = new TestRunnerEngine();
        $r->run('passing', static function ($r): void { $r->assertTrue(true); });
        $r->run('failing', static function ($r): void { $r->assertTrue(false, 'nope'); });
        $t->assertSame(2, $r->count());
        $t->assertSame(1, $r->report(), 'یک شکست → گزارش ۱');
        $t->assertSame(2, $r->assertionCount());
    });

    // ۲) Assertion
    $t->run('موتور Assertion برابری و پرتاب را تشخیص می‌دهد', function () use ($t): void {
        $a = new AssertionEngine();
        $t->assertTrue($a->equal(1, 1));
        $t->assertFalse($a->equal(1, '1'));
        $t->assertTrue($a->true(true));
        $t->assertTrue($a->throws(\RuntimeException::class, static function (): void { throw new \RuntimeException('x'); }));
        $t->assertFalse($a->throws(\RuntimeException::class, static function (): void {}));
        $t->assertTrue($a->contains('hello world', 'world'));
    });

    // ۳) Mock
    $t->run('موتور Mock اسپای و stub می‌سازد', function () use ($t): void {
        $m = new MockEngine();
        $spy = $m->spy();
        $spy->doSomething('a', 'b');
        $spy->doMore();
        $t->assertSame(2, $m->callCount($spy));
        $stub = $m->stub(42);
        $t->assertSame(42, $stub());
    });

    // ۴) Fixture
    $t->run('موتور Fixture ذخیره و بازیابی می‌کند', function () use ($t): void {
        $f = new FixtureEngine();
        $f->set('user', ['name' => 'امیر']);
        $t->assertTrue($f->has('user'));
        $t->assertSame(['name' => 'امیر'], $f->get('user'));
        $t->assertFalse($f->has('missing'));
    });

    // ۵) Static Analyzer (DoD #۳)
    $t->run('موتور Static Analyzer eval و var_dump را رد می‌کند', function () use ($t): void {
        $sa = new StaticAnalyzerEngine();
        $v = $sa->analyze('<?php eval($_GET["x"]); var_dump($y); $z = 1;');
        $t->assertTrue(in_array('eval forbidden', $v, true));
        $t->assertTrue(in_array('var_dump forbidden', $v, true));
        $clean = $sa->analyze('<?php $x = 1 + 2; return $x;');
        $t->assertSame([], $clean, 'کد پاک باید بدون نقض باشد');
    });

    // ۶) Code Style (DoD #۳)
    $t->run('موتور Code Style خط بلند و tab را رد می‌کند', function () use ($t): void {
        $cs = new CodeStyleEngine();
        $long = str_repeat('a', 130);
        $issues = $cs->check("<?php \$x = \"{$long}\";\n\t\$y = 1;");
        $t->assertTrue(count($issues) >= 2, 'باید خط بلند و tab را گزارش کند');
        $clean = $cs->check("<?php \$x = 1;\n");
        $t->assertSame([], $clean);
    });

    // ۷) Deprecation Guard (DoD #۴)
    $t->run('موتور Deprecation Guard توابع منسوخ را رد می‌کند', function () use ($t): void {
        $dg = new DeprecationGuardEngine();
        $found = $dg->scan('<?php mysql_connect("h","u","p"); create_function("", "");');
        $t->assertTrue(count($found) >= 2, 'mysql_connect و create_function باید یافت شوند');
        $t->assertSame([], $dg->scan('<?php $pdo = new PDO("sqlite::memory:");'));
    });

    // ۸) Debug
    $t->run('موتور Debug مقادیر را ثبت می‌کند', function () use ($t): void {
        $d = new DebugEngine();
        $d->dump(['x' => 1], 'label');
        $d->log('پیام');
        $t->assertSame(2, count($d->entries()));
    });

    // ۹) Profiler
    $t->run('موتور Profiler زمان را اندازه می‌گیرد', function () use ($t): void {
        $p = new ProfilerEngine();
        $p->start('seg');
        usleep(2000);
        $elapsed = $p->stop('seg');
        $t->assertTrue($elapsed > 0.0);
    });

    // ۱۰) Event Emitter
    $t->run('موتور Event Emitter رویدادها را صادر می‌کند', function () use ($t): void {
        $e = new EventEmitterEngine();
        $e->emit('boot.start');
        $e->emit('boot.end', ['ms' => 12]);
        $t->assertSame(2, $e->count());
    });

    // ۱۱) Domain Event
    $t->run('موتور Domain Event رخدادها را ثبت و بازپخش می‌کند', function () use ($t): void {
        $de = new DomainEventEngine();
        $de->record('order.placed', ['order' => 1001]);
        $de->record('order.paid', ['order' => 1001]);
        $t->assertSame(2, $de->count());
        $since = $de->since(1);
        $t->assertSame(1, count($since));
        $t->assertSame('order.paid', $since[0]['type']);
    });

    // ۱۲) Value Object
    $t->run('موتور Value Object برابری، هش و فریز دارد', function () use ($t): void {
        $vo = new ValueObjectEngine();
        $t->assertTrue($vo->equals(['a' => 1], ['a' => 1]));
        $t->assertFalse($vo->equals(['a' => 1], ['a' => 2]));
        $t->assertSame($vo->hash(['a' => 1]), $vo->hash(['a' => 1]));
        $frozen = $vo->freeze(['k' => 'v']);
        $t->assertSame(['k' => 'v'], $frozen->value);
    });

    // ۱۳) Deployment
    $t->run('موتور Deployment دروازهٔ CI را اجرا می‌کند', function () use ($t): void {
        $dep = new DeploymentEngine();
        $dep->step('tests', static function (): void {});
        $dep->step('broken', static function (): void { throw new \RuntimeException('fail'); });
        $t->assertSame(2, $dep->stepCount());
        $failed = $dep->runGate();
        $t->assertSame(1, count($failed), 'یک قدم شکست‌خورده باید گزارش شود');
    });

    // ۱۴) بوت یکپارچهٔ پشتهٔ کامل گام ۱۱
    $t->run('بوت یکپارچهٔ پشتهٔ کامل با ابزارهای تست و کیفیت سبز است', function () use ($t): void {
        $stack = tavaanTestStack();
        $boot = new Boot($stack);
        $boot->boot();
        $t->assertTrue($boot->isHealthy(), 'پشتهٔ ' . count($stack) . ' مؤلفه‌ای باید سالم باشد');
        $boot->shutdown();
    });
};
