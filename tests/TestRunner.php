<?php

declare(strict_types=1);

namespace Tavaan\Tests;

use Tavaan\Exception\TestException;

/**
 * تست‌رنر بومی Tavaan — بدون وابستگی خارجی (جایگزین بومی PHPUnit).
 *
 * قاعدهٔ سند: «همهٔ ابزارها (تست، تحلیل ایستا، سبک کد، دیباگ) به‌صورت بومی
 * پیاده می‌شوند تا در هر محیطی قابل اجرا باشد.»
 * نقض رفتار تست = TestException (تاکسونومی: TestRunner، Assertion، Mock، Fixture).
 */
final class TestRunner
{
    /** @var list<array{name:string, ok:bool, message:string}> */
    private array $results = [];

    private int $assertions = 0;

    /**
     * اجرای یک تست؛ هر شکست ثبت می‌شود (هیچ silent failure مجاز نیست).
     */
    public function run(string $name, callable $test): void
    {
        try {
            $test($this);
            $this->results[] = ['name' => $name, 'ok' => true, 'message' => ''];
        } catch (\Throwable $e) {
            $this->results[] = [
                'name' => $name,
                'ok' => false,
                'message' => $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine(),
            ];
        }
    }

    /** سنجش برابری سخت‌گیرانه. */
    public function assertSame(mixed $expected, mixed $actual, string $message = ''): void
    {
        $this->assertions++;
        if ($expected !== $actual) {
            TestException::raise(
                $message !== '' ? $message : sprintf(
                    'شکست سنجش — expected %s, got %s',
                    var_export($expected, true),
                    var_export($actual, true),
                ),
            );
        }
    }

    /** سنجش null بودن. */
    public function assertNull(mixed $actual, string $message = ''): void
    {
        $this->assertions++;
        if ($actual !== null) {
            TestException::raise($message !== '' ? $message : 'شکست سنجش — مقدار null نیست');
        }
    }

    /** سنجش درستی شرط. */
    public function assertTrue(bool $condition, string $message = ''): void
    {
        $this->assertions++;
        if ($condition !== true) {
            TestException::raise($message !== '' ? $message : 'شکست سنجش — condition is not true');
        }
    }

    /** سنجش نادرستی شرط. */
    public function assertFalse(bool $condition, string $message = ''): void
    {
        $this->assertTrue($condition === false, $message !== '' ? $message : 'شکست سنجش — condition is not false');
    }

    /** سنجش عضویت در فضای‌نام/سلسله‌مراتب کلاس. */
    public function assertInstanceOf(string $expected, mixed $actual, string $message = ''): void
    {
        $this->assertions++;
        if (!$actual instanceof $expected) {
            TestException::raise($message !== '' ? $message : sprintf(
                'شکست سنجش نوع — expected instance of %s',
                $expected,
            ));
        }
    }

    /**
     * سنجش پرتاب استثنای مورد انتظار (و بازگشت آن برای سنجش‌های بیشتر).
     *
     * @return \Throwable
     */
    public function expectException(string $exceptionClass, callable $fn, string $message = ''): object
    {
        $this->assertions++;
        try {
            $fn();
        } catch (\Throwable $e) {
            if (!$e instanceof $exceptionClass) {
                TestException::raise($message !== '' ? $message : sprintf(
                    'استثنای نادرست — expected %s, got %s: %s',
                    $exceptionClass,
                    $e::class,
                    $e->getMessage(),
                ));
            }

            return $e;
        }

        TestException::raise($message !== '' ? $message : sprintf(
            'هیچ استثنایی پرتاب نشد — expected %s',
            $exceptionClass,
        ));
    }

    /** @return list<array{name:string, ok:bool, message:string}> */
    public function results(): array
    {
        return $this->results;
    }

    public function assertionCount(): int
    {
        return $this->assertions;
    }

    /**
     * گزارش نهایی دوزبانه؛ کد خروج: ۰ = همه سبز، ۱ = حداقل یک قرمز.
     */
    public function report(): int
    {
        $total = count($this->results);
        $failed = count(array_filter($this->results, static fn (array $r): bool => !$r['ok']));
        $passed = $total - $failed;

        echo "=====================================================\n";
        echo " گزارش تست‌های بومی Tavaan — Tavaan Native Test Report\n";
        echo "=====================================================\n";

        foreach ($this->results as $r) {
            echo sprintf(
                " [%s] %s%s\n",
                $r['ok'] ? 'سبز PASS' : 'قرمز FAIL',
                $r['name'],
                $r['ok'] ? '' : '  ⇒ ' . $r['message'],
            );
        }

        echo "-----------------------------------------------------\n";
        echo sprintf(
            " مجموع: %d · سبز: %d · قرمز: %d · سنجش‌ها: %d\n",
            $total,
            $passed,
            $failed,
            $this->assertions,
        );
        echo $failed === 0
            ? " نتیجه: همهٔ دروازه‌ها سبز هستند — ALL GREEN\n"
            : " نتیجه: شکست دروازهٔ CI — GATE FAILED\n";
        echo "=====================================================\n";

        return $failed === 0 ? 0 : 1;
    }
}
