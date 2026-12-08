<?php

declare(strict_types=1);

use Tavaan\Engines\Process\ProcessEngine;
use Tavaan\Engines\TestRunner\TestResult;
use Tavaan\Engines\TestRunner\TestRunnerEngine;
use Tavaan\Engines\TestRunner\TestRunnerEngineFactory;
use Tavaan\Engines\TestRunner\TestSuite;
use Tavaan\Engines\TestRunner\TestSummary;
use Tavaan\Exception\TestException;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور TestRunner (موتور ۸۵، گروه ۱۰ — canonical).
 *
 * پوشش CRITICAL: مالکیت canonical — tests/TestRunner.php یک shim نازک روی این
 * موتور است (BC شفاف، ۹۹۰ تست موجود سبز). HIGH: تاکسونومی — شکست ادعا
 * TestException (نه \RuntimeException). discover() فایل‌های *Test.php را می‌یابد؛
 * runIsolated() زیرفرمان با مهلت (sleep → killed, ok=false, message='timeout').
 * نتایج ساختاریافته: TestResult/TestSuite/TestSummary + toJson.
 */

return static function (TestRunner $t): void {
    $mk = static function (): TestRunnerEngine {
        return TestRunnerEngineFactory::create();
    };

    // کارخانه + مانیفست.
    $t->run('TestRunner factory بدون وابستگی سازنده می‌سازد', function () use ($t, $mk): void {
        $e = $mk();
        $t->assertInstanceOf(TestRunnerEngine::class, $e);
        $t->assertSame('engine.test-runner', $e->manifest()->id);
        $t->assertSame([], $e->manifest()->dependsOn);
    });

    // run ok/fail + TestException (نه RuntimeException).
    $t->run('TestRunner HIGH taxonomy: run ok سبز، fail قرمز با TestException', function () use ($t, $mk): void {
        $e = $mk();
        $e->run('ok', static fn (TestRunnerEngine $r): mixed => $r->assertTrue(true));
        $e->run('fail', static fn (TestRunnerEngine $r): mixed => $r->assertSame(1, 2));
        // assertSame مستقیماً TestException پرتاب می‌کند (نه RuntimeException).
        $caught = $e->expectException(TestException::class, static function () use ($e): void {
            $e->assertSame(1, 2);
        });
        $t->assertInstanceOf(TestException::class, $caught);
        $results = $e->results();
        $t->assertSame(2, count($results), 'دو نتیجه');
        $t->assertTrue($results[0]->ok, 'ok سبز');
        $t->assertFalse($results[1]->ok, 'fail قرمز');
        $t->assertTrue(str_contains($results[1]->message, 'expected'), 'پیام expected دارد');
        $t->assertInstanceOf(TestResult::class, $results[0]);
    });

    // expectException: استثنا را برمی‌گرداند.
    $t->run('TestRunner expectException: استثنای مورد انتظار را برمی‌گرداند', function () use ($t, $mk): void {
        $e = $mk();
        $ret = $e->expectException(\RuntimeException::class, static function (): void {
            throw new \RuntimeException('boom');
        });
        $t->assertInstanceOf(\RuntimeException::class, $ret);
        $t->assertTrue(str_contains($ret->getMessage(), 'boom'), "string-contains");
    });

    // report: 0 iff همه سبز.
    $t->run('TestRunner report(): ۰ iff همه سبز، ۱ iff حداقل یک قرمز', function () use ($t, $mk): void {
        $green = $mk();
        $green->run('a', static fn (TestRunnerEngine $r): mixed => $r->assertTrue(true));
        $green->run('b', static fn (TestRunnerEngine $r): mixed => $r->assertSame(1, 1));
        ob_start();
        $code = $green->report();
        ob_end_clean();
        $t->assertSame(0, $code, 'همه سبز → ۰');

        $red = $mk();
        $red->run('a', static fn (TestRunnerEngine $r): mixed => $r->assertTrue(true));
        $red->run('b', static fn (TestRunnerEngine $r): mixed => $r->assertTrue(false, 'nope'));
        ob_start();
        $code2 = $red->report();
        ob_end_clean();
        $t->assertSame(1, $code2, 'حداقل یک قرمز → ۱');
    });

    // summary + toJson.
    $t->run('TestRunner summary()/toJson(): ساختاریافته برای CI', function () use ($t, $mk): void {
        $e = $mk();
        $e->run('a', static fn (TestRunnerEngine $r): mixed => $r->assertTrue(true));
        $e->run('b', static fn (TestRunnerEngine $r): mixed => $r->assertTrue(false, 'x'));
        $s = $e->summary();
        $t->assertInstanceOf(TestSummary::class, $s);
        $t->assertSame(2, $s->total);
        $t->assertSame(1, $s->failed);
        $t->assertFalse($s->isGreen());
        $json = $e->toJson();
        $t->assertTrue(str_contains($json, '"results"'), 'toJson شامل results');
        $t->assertTrue(str_contains($json, '"summary"'), 'toJson شامل summary');
    });

    // discover: فایل‌های *Test.php را می‌یابد.
    $t->run('TestRunner HIGH discover: فایل‌های *Test.php را می‌یابد و TestSuite می‌سازد', function () use ($t, $mk): void {
        $dir = sys_get_temp_dir() . '/tavaan-tr-disc-' . bin2hex(random_bytes(3));
        @mkdir($dir, 0755, true);
        file_put_contents($dir . '/FooTest.php', "<?php return static fn(\$t) => \$t->assertTrue(true);");
        file_put_contents($dir . '/BarTest.php', "<?php return static fn(\$t) => \$t->assertTrue(true);");
        file_put_contents($dir . '/notest.txt', 'nope');
        $e = $mk();
        $suite = $e->discover($dir);
        $t->assertInstanceOf(TestSuite::class, $suite);
        $t->assertSame(2, $suite->count(), 'دو فایل *Test.php');
        foreach ($suite->files as $f) {
            $t->assertTrue(str_ends_with($f, 'Test.php'));
        }
        @unlink($dir . '/FooTest.php');
        @unlink($dir . '/BarTest.php');
        @unlink($dir . '/notest.txt');
        @rmdir($dir);
    });

    // runIsolated: sleep → killed at timeout, ok=false, message='timeout'.
    $t->run('TestRunner HIGH runIsolated: sleep(60) → killed در timeout، ok=false message=timeout', function () use ($t): void {
        $e = TestRunnerEngineFactory::create(new ProcessEngine());
        $dir = sys_get_temp_dir() . '/tavaan-tr-iso-' . bin2hex(random_bytes(3));
        @mkdir($dir, 0755, true);
        $sleepFile = $dir . '/SleepTest.php';
        file_put_contents($sleepFile, "<?php sleep(60);");
        $suite = new TestSuite('iso', [$sleepFile], 5);
        $results = $e->runIsolated($suite);
        $t->assertSame(1, count($results));
        $t->assertFalse($results[0]->ok, 'timeout → fail');
        $t->assertTrue(str_contains($results[0]->message, 'timeout'), "string-contains");
        @unlink($sleepFile);
        @rmdir($dir);
    });

    // runIsolated بدون ProcessEngine → استثنا.
    $t->run('TestRunner runIsolated: بدون ProcessEngine → TestRunnerEngineException', function () use ($t, $mk): void {
        $e = $mk();
        $suite = new TestSuite('x', ['/nonexistent'], 1);
        $t->expectException(\Tavaan\Engines\TestRunner\Exceptions\TestRunnerEngineException::class, static function () use ($e, $suite): void {
            $e->runIsolated($suite);
        });
    });

    // تاکسونومی: بدون \RuntimeException خام در کد موتور (throw new).
    $t->run('TestRunner امنیت: بدون throw new \\RuntimeException در موتور (grep)', function () use ($t): void {
        $src = (string) file_get_contents(__DIR__ . '/../src/TestRunnerEngine.php');
        $t->assertFalse(str_contains($src, 'new \RuntimeException'), 'نباید throw new \RuntimeException داشته باشد');
        $t->assertFalse(str_contains($src, 'new RuntimeException'), 'نباید throw new RuntimeException داشته باشد');
    });

    // framework TR delegation: shim روی موتور کار می‌کند (الگوی use($r) مثل ۹۹۰ تست).
    $t->run('TestRunner CRITICAL delegation: tests/TestRunner.php shim روی موتور کار می‌کند', function () use ($t): void {
        $r = new TestRunner();
        $r->run('shim-ok', static function () use ($r): void { $r->assertTrue(true); });
        $r->run('shim-fail', static function () use ($r): void { $r->assertSame(1, 2); });
        $results = $r->results();
        $t->assertSame(2, count($results));
        $t->assertTrue($results[0]['ok']);
        $t->assertFalse($results[1]['ok']);
        $t->assertTrue(str_contains($results[1]['message'], 'expected'));
        ob_start();
        $code = $r->report();
        ob_end_clean();
        $t->assertSame(1, $code, 'یک شکست → ۱');
    });
};
