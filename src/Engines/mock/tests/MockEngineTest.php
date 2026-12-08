<?php

declare(strict_types=1);

/**
 * رابط نمونه برای آزمون ماک رفتاری (تعریف یک‌بار در زمان require).
 */
interface TavaanMockRepoInterface
{
    public function find(int $id): mixed;

    public function save(array $data): bool;
}

use Tavaan\Engines\Config;
use Tavaan\Engines\Hashing\HashingEngine;
use Tavaan\Engines\Mock\MockEngine;
use Tavaan\Engines\Mock\MockEngineFactory;
use Tavaan\Engines\Mock\MockInvocation;
use Tavaan\Engines\Mock\MockSpec;
use Tavaan\Engines\Mock\MockSpy;
use Tavaan\Engines\Mock\Exceptions\MockEngineException;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور Mock (موتور ۸۷، گروه ۱۰).
 *
 * پوشش HIGH: دروازهٔ فقط-تست (doBoot در تولید MockEngineException پرتاب می‌کند)؛
 * ماک مبتنی بر ReflectionClass (double رفتاری با __call، مقادیر ثابت، ثبت
 * فراخوانی)؛ کلاس final قابل ماک نیست (رد، بدون eval). MockSpy با بافر private
 * (رفع بردار تزریق لاگ) + record() تغییرناپذیر. بدون eval/unserialize (grep).
 */

return static function (TestRunner $t): void {
    // کارخانه.
    $t->run('Mock factory بدون Config سازنده می‌سازد', function () use ($t): void {
        $e = MockEngineFactory::create();
        $t->assertInstanceOf(MockEngine::class, $e);
        $t->assertSame('engine.mock', $e->manifest()->id);
        $t->assertSame([], $e->manifest()->dependsOn);
    });

    // دروازهٔ فقط-تست: boot در تولید رد، در تست مجاز.
    $t->run('Mock HIGH test-only guard: boot در تولید رد، در تست مجاز', function () use ($t): void {
        $prev = getenv('APP_ENV');
        try {
            putenv('APP_ENV=production');
            $prod = MockEngineFactory::create();
            $prod->register();
            $t->expectException(MockEngineException::class, static function () use ($prod): void {
                $prod->boot();
            }, 'بوت در تولید باید MockEngineException بدهد');

            putenv('APP_ENV=test');
            $test = MockEngineFactory::create();
            $test->register();
            $test->boot();
            $t->assertSame('booted', $test->state());
            $t->assertTrue($test->isHealthy(), 'در تست سالم است');
            $test->shutdown();
        } finally {
            putenv('APP_ENV=' . (string) $prev);
        }
    });

    // mock: double رفتاری با __call، مقادیر ثابت، ثبت فراخوانی.
    $t->run('Mock mock(): double رفتاری، find() مقدار ثابت و فراخوانی ثبت می‌شود', function () use ($t): void {
        $e = MockEngineFactory::create();
        $user = ['id' => 7, 'name' => 'امیر'];
        $mock = $e->mock(TavaanMockRepoInterface::class, ['find' => $user, 'save' => true]);
        $t->assertTrue($mock->spec instanceof MockSpec, 'spec تزریق می‌شود');
        $found = $mock->find(7);
        $t->assertSame($user, $found, 'find مقدار ثابت برمی‌گرداند');
        $t->assertTrue($mock->save(['x' => 1]), 'save مقدار ثابت برمی‌گرداند');
        $t->assertSame(2, $e->callCount($mock), 'دو فراخوانی ثبت شد');
        $inv = $mock->invocations();
        $t->assertInstanceOf(MockInvocation::class, $inv[0]);
        $t->assertSame('find', $inv[0]->method);
        $t->assertSame([7], $inv[0]->args);
        $t->assertSame($user, $inv[0]->return);
    });

    // mock: کلاس final رد می‌شود (cannot override).
    $t->run('Mock mock(): کلاس final رد می‌شود (MockEngineException)', function () use ($t): void {
        $e = MockEngineFactory::create();
        $t->expectException(MockEngineException::class, static function () use ($e): void {
            $e->mock(HashingEngine::class, ['sha256' => 'x']);
        }, 'final class نباید قابل ماک باشد');
    });

    // mock: کلاس/رابط ناموجود رد می‌شود.
    $t->run('Mock mock(): کلاس ناموجود رد می‌شود', function () use ($t): void {
        $e = MockEngineFactory::create();
        $t->expectException(MockEngineException::class, static function () use ($e): void {
            $e->mock('NoSuch\\Class\\Here', []);
        });
    });

    // spy: __call ثبت می‌کند + callCount.
    $t->run('Mock spy(): __call فراخوانی‌ها را ثبت می‌کند و callCount درست است', function () use ($t): void {
        $e = MockEngineFactory::create();
        $spy = $e->spy();
        $spy->doSomething('a', 'b');
        $spy->doMore();
        $t->assertSame(2, $e->callCount($spy));
        $calls = $spy->calls();
        $t->assertInstanceOf(MockInvocation::class, $calls[0]);
        $t->assertSame('doSomething', $calls[0]->method);
        $t->assertSame(['a', 'b'], $calls[0]->args);
    });

    // stub: مقدار ثابت برمی‌گرداند.
    $t->run('Mock stub(): همواره مقدار ثابت برمی‌گرداند', function () use ($t): void {
        $e = MockEngineFactory::create();
        $stub = $e->stub(42);
        $t->assertSame(42, $stub());
        $t->assertSame(42, $stub());
    });

    // MockSpy immutable record().
    $t->run('Mock MockSpy record(): نمونهٔ جدید با فراخوانی افزوده (سبک تغییرناپذیر)', function () use ($t): void {
        $spy = new MockSpy();
        $spy->ping();
        $next = $spy->record('pong', [1]);
        $t->assertSame(1, count($spy->calls()), 'اصل جهش نمی‌یابد');
        $t->assertSame(2, count($next->calls()), 'نسخهٔ جدید دو فراخوانی دارد');
        $t->assertSame('pong', $next->calls()[1]->method);
    });

    // امنیت: بدون eval/unserialize در کد موتور.
    $t->run('Mock امنیت: بدون eval/unserialize در موتور (grep)', function () use ($t): void {
        $src = (string) file_get_contents(__DIR__ . '/../src/MockEngine.php');
        $t->assertFalse(str_contains($src, 'eval('), 'نباید eval داشته باشد');
        $t->assertFalse(str_contains($src, 'unserialize('), 'نباید unserialize داشته باشد');
        // MockSpy نیز بدون فیلد public جهش‌پذیر.
        $spy = (string) file_get_contents(__DIR__ . '/../src/MockSpy.php');
        $t->assertFalse(str_contains($spy, 'public array $calls'), 'فیلد public calls حذف شده');
    });
};
