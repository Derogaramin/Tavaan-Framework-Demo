<?php

declare(strict_types=1);

namespace Tavaan\Tests;

use Tavaan\Engines\TestRunner\TestResult;
use Tavaan\Engines\TestRunner\TestRunnerEngine;

/**
 * Shim نازک روی TestRunnerEngine (موتور ۸۵ canonical).
 *
 * tests/TestRunner.php پیش‌پیاده‌سازی مستقل بود؛ اکنون مالک یکتای اجرای تست،
 * موتور لایهٔ موتور (manifest-tracked، lifecycle-managed) است و این کلاس فقط
 * BC شفاف فراهم می‌کند: همان API (run/assertSame/assertTrue/assertFalse/
 * assertNull/assertInstanceOf/expectException/results/assertionCount/report).
 * شکست ادعا → TestException (تاکسونومی، نه \RuntimeException). همهٔ ۹۹۰ تست
 * موجود بدون تغییر سبز می‌مانند.
 */
final class TestRunner
{
    private TestRunnerEngine $engine;

    public function __construct()
    {
        $this->engine = new TestRunnerEngine();
    }

    public function run(string $name, callable $test): void
    {
        $this->engine->run($name, $test);
    }

    public function assertSame(mixed $expected, mixed $actual, string $message = ''): void
    {
        $this->engine->assertSame($expected, $actual, $message);
    }

    public function assertNull(mixed $actual, string $message = ''): void
    {
        $this->engine->assertNull($actual, $message);
    }

    public function assertTrue(bool $condition, string $message = ''): void
    {
        $this->engine->assertTrue($condition, $message);
    }

    public function assertFalse(bool $condition, string $message = ''): void
    {
        $this->engine->assertFalse($condition, $message);
    }

    public function assertInstanceOf(string $expected, mixed $actual, string $message = ''): void
    {
        $this->engine->assertInstanceOf($expected, $actual, $message);
    }

    /** @return \Throwable */
    public function expectException(string $exceptionClass, callable $fn, string $message = ''): object
    {
        return $this->engine->expectException($exceptionClass, $fn, $message);
    }

    /** @return list<array{name:string, ok:bool, message:string}> */
    public function results(): array
    {
        return array_map(static fn (TestResult $r): array => [
            'name' => $r->name,
            'ok' => $r->ok,
            'message' => $r->message,
        ], $this->engine->results());
    }

    public function assertionCount(): int
    {
        return $this->engine->assertionCount();
    }

    public function report(): int
    {
        return $this->engine->report();
    }
}
