<?php

declare(strict_types=1);

namespace Tavaan\Engines\TestRunner;

use Tavaan\Engines\Process\ProcessEngine;
use Tavaan\Exception\Infrastructure\Process as ProcessException;

/**
 * کمکی اجرای ایزولهٔ زیرفرمانی — تغییرناپذیر.
 *
 * مسئولیت: اجرای هر فایل تست در یک زیرفرمان جداگانه با مهلت (ProcessEngine)،
 * تفسیر خروج/timeout به TestResult. استخراج‌شده از موتور تا فایل موتور زیر
 * سقف خط منطقی بماند. timeout → ok=false, message='timeout'.
 */
final readonly class IsolatedRunner
{
    public function __construct(private ProcessEngine $process)
    {
    }

    /** @return list<TestResult> */
    public function run(TestSuite $suite): array
    {
        $timeout = $suite->timeout ?? 30;
        $results = [];
        foreach ($suite->files as $file) {
            $results[] = $this->runOne($file, $timeout);
        }

        return $results;
    }

    private function runOne(string $file, int $timeout): TestResult
    {
        $start = microtime(true);
        try {
            $r = $this->process->run([PHP_BINARY, $file], null, $timeout);

            return new TestResult(basename($file), $r['exit'] === 0, $r['exit'] === 0 ? '' : 'exit code ' . $r['exit'], $this->elapsed($start));
        } catch (ProcessException) {
            return new TestResult(basename($file), false, 'timeout', $this->elapsed($start));
        }
    }

    private function elapsed(float $start): float
    {
        return round((microtime(true) - $start) * 1000.0, 2);
    }
}
