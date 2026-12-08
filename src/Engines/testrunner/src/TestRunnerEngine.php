<?php

declare(strict_types=1);

namespace Tavaan\Engines\TestRunner;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Assertion\AssertionEngine;
use Tavaan\Engines\Process\ProcessEngine;
use Tavaan\Engines\TestRunner\Exceptions\TestRunnerEngineException;
use Tavaan\Exception\Infrastructure\Process as ProcessException;
use Tavaan\Exception\TestException;

/**
 * موتور ۸۵ — Test Runner: اجراکنندهٔ تست بومی canonical (phase 1000، testing).
 *
 * مالک یکتای اجرای تست در لایهٔ موتور (tests/TestRunner.php یک shim نازک روی
 * این موتور است — BC شفاف). تاکسونومی: شکست ادعا → TestException (نه
 * \RuntimeException). discover() فایل‌های *Test.php را می‌یابد؛ runSuite()
 * in-process اجرا می‌کند؛ runIsolated() زیرفرمان با مهلت می‌سازد (ProcessEngine).
 * نتیجه ساختاریافته: TestResult/TestSuite/TestSummary + toJson() برای CI.
 */
final class TestRunnerEngine extends AbstractEngine
{
    /** @var list<TestResult> */
    private array $results = [];

    private int $assertions = 0;

    public function __construct(
        private readonly ?ProcessEngine $process = null,
        private readonly ?AssertionEngine $assertion = null,
    ) {
    }

    public function run(string $name, callable $test): void
    {
        $start = microtime(true);
        try {
            $test($this);
            $this->results[] = new TestResult($name, true, '', $this->elapsed($start));
        } catch (\Throwable $e) {
            $this->results[] = new TestResult(
                $name,
                false,
                $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine(),
                $this->elapsed($start),
                $e->getFile(),
                $e->getLine(),
            );
        }
    }

    public function assertSame(mixed $expected, mixed $actual, string $message = ''): void
    {
        $this->assertions++;
        $ok = $this->assertion?->equal($expected, $actual) ?? ($expected === $actual);
        if (!$ok) {
            TestException::raise($message !== '' ? $message : sprintf('شکست سنجش — expected %s, got %s', var_export($expected, true), var_export($actual, true)));
        }
    }

    public function assertTrue(bool $condition, string $message = ''): void
    {
        $this->assertions++;
        $ok = $this->assertion?->true($condition) ?? ($condition === true);
        if (!$ok) {
            TestException::raise($message !== '' ? $message : 'شکست سنجش — condition is not true');
        }
    }

    public function assertFalse(bool $condition, string $message = ''): void
    {
        $this->assertTrue($condition === false, $message !== '' ? $message : 'شکست سنجش — condition is not false');
    }

    public function assertNull(mixed $actual, string $message = ''): void
    {
        $this->assertions++;
        if ($actual !== null) {
            TestException::raise($message !== '' ? $message : 'شکست سنجش — مقدار null نیست');
        }
    }

    public function assertInstanceOf(string $expected, mixed $actual, string $message = ''): void
    {
        $this->assertions++;
        if (!$actual instanceof $expected) {
            TestException::raise($message !== '' ? $message : sprintf('شکست سنجش نوع — expected instance of %s', $expected));
        }
    }

    public function expectException(string $exceptionClass, callable $fn, string $message = ''): object
    {
        $this->assertions++;
        try {
            $fn();
        } catch (\Throwable $e) {
            if (!$e instanceof $exceptionClass) {
                TestException::raise($message !== '' ? $message : sprintf('استثنای نادرست — expected %s, got %s: %s', $exceptionClass, $e::class, $e->getMessage()));
            }

            return $e;
        }
        TestException::raise($message !== '' ? $message : sprintf('هیچ استثنایی پرتاب نشد — expected %s', $exceptionClass));
    }

    /** @return list<TestResult> */
    public function results(): array
    {
        return $this->results;
    }

    public function assertionCount(): int
    {
        return $this->assertions;
    }

    public function count(): int
    {
        return count($this->results);
    }

    public function report(): int
    {
        $total = count($this->results);
        $failed = count(array_filter($this->results, static fn (TestResult $r): bool => !$r->ok));
        $passed = $total - $failed;
        echo "=====================================================\n";
        echo " گزارش تست‌های بومی Tavaan — Tavaan Native Test Report\n";
        echo "=====================================================\n";
        foreach ($this->results as $r) {
            echo sprintf(" [%s] %s%s\n", $r->ok ? 'سبز PASS' : 'قرمز FAIL', $r->name, $r->ok ? '' : '  ⇒ ' . $r->message);
        }
        echo "-----------------------------------------------------\n";
        echo sprintf(" مجموع: %d · سبز: %d · قرمز: %d · سنجش‌ها: %d\n", $total, $passed, $failed, $this->assertions);
        echo $failed === 0 ? " نتیجه: همهٔ دروازه‌ها سبز هستند — ALL GREEN\n" : " نتیجه: شکست دروازهٔ CI — GATE FAILED\n";
        echo "=====================================================\n";

        return $failed === 0 ? 0 : 1;
    }

    public function toJson(): string
    {
        $payload = [
            'summary' => $this->summary(),
            'results' => array_map(static fn (TestResult $r): array => [
                'name' => $r->name, 'ok' => $r->ok, 'message' => $r->message, 'duration_ms' => $r->durationMs,
            ], $this->results),
        ];

        return (string) json_encode($payload, JSON_UNESCAPED_UNICODE);
    }

    public function summary(): TestSummary
    {
        $total = count($this->results);
        $failed = count(array_filter($this->results, static fn (TestResult $r): bool => !$r->ok));
        $dur = array_sum(array_map(static fn (TestResult $r): float => $r->durationMs, $this->results));

        return new TestSummary($total, $total - $failed, $failed, 0, $this->assertions, $dur);
    }

    public function discover(string $dir): TestSuite
    {
        $files = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if ($f->isFile() && str_ends_with($f->getFilename(), 'Test.php')) {
                $files[] = (string) $f->getPathname();
            }
        }
        sort($files);

        return new TestSuite(basename($dir), $files);
    }

    /** @return list<TestResult> */
    public function runSuite(TestSuite $suite): array
    {
        $new = [];
        foreach ($suite->files as $file) {
            $before = count($this->results);
            $this->runFileInProcess($file);
            $new = array_merge($new, array_slice($this->results, $before));
        }

        return $new;
    }

    /** @return list<TestResult> */
    public function runIsolated(TestSuite $suite): array
    {
        if ($this->process === null) {
            TestRunnerEngineException::raise('ProcessEngine تزریق نشده — runIsolated unavailable', []);
        }

        return (new IsolatedRunner($this->process))->run($suite);
    }

    private function runFileInProcess(string $file): void
    {
        $closure = require $file;
        if (!$closure instanceof \Closure) {
            return;
        }
        $engine = $this;
        $this->run(basename($file), static function () use ($closure, $engine): void {
            $closure($engine);
        });
    }

    private function elapsed(float $start): float
    {
        return round((microtime(true) - $start) * 1000.0, 2);
    }

    protected function isHealthyCheck(): bool
    {
        return true;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.test-runner',
            version: '0.1.0',
            name: 'Test Runner',
            persianName: 'اجراکنندهٔ تست',
            contract: 'EngineContract',
            layer: 1,
            phase: 1000,
            group: 'testing',
            profile: ['shared', 'full'],
            survival: 'non-vital',
            dependsOn: [],
            swappable: false,
            minImplementations: 1,
        );
    }
}
