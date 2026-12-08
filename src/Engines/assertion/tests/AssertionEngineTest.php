<?php

declare(strict_types=1);

use Tavaan\Engines\Assertion\AssertionEngine;
use Tavaan\Engines\Assertion\AssertionEngineFactory;
use Tavaan\Engines\Assertion\AssertionFailure;
use Tavaan\Engines\Assertion\Exceptions\AssertionEngineException;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور Assertion (موتور ۸۶، گروه ۱۰).
 *
 * پوشش HIGH: ادعاهای پرتاب‌کننده (assertEqual/True/False/Null/InstanceOf/Count/
 * StringContains/Empty/ArrayHasKey) در شکست AssertionEngineException با پیام دوزبانه
 * و expected/actual می‌پرازند؛ assertThrows استثنای گرفته‌شده را برمی‌گرداند و
 * «هیچ استثنایی پرتاب نشد» را رد می‌کند. گزاره‌های BC (equal/true/false/throws/
 * contains) همچنان bool برمی‌گردانند. بدون eval/unserialize (grep).
 */

return static function (TestRunner $t): void {
    $mk = static function (): AssertionEngine {
        return AssertionEngineFactory::create();
    };

    // کارخانه.
    $t->run('Assertion factory بدون وابستگی سازنده می‌سازد', function () use ($t, $mk): void {
        $e = $mk();
        $t->assertInstanceOf(AssertionEngine::class, $e);
        $t->assertSame('engine.assertion', $e->manifest()->id);
        $t->assertSame([], $e->manifest()->dependsOn);
    });

    // assertEqual: برابر → بدون پرتاب؛ نابرابر → AssertionEngineException با expected/actual.
    $t->run('Assertion assertEqual: برابر بدون پرتاب، نابرابر با پیام expected/actual پرتاب می‌کند', function () use ($t, $mk): void {
        $e = $mk();
        $e->assertEqual(1, 1);
        $e->assertEqual('a', 'a');
        $t->expectException(AssertionEngineException::class, static function () use ($e): void {
            $e->assertEqual(1, 2);
        });
        $caught = $e->assertThrows(AssertionEngineException::class, static function () use ($e): void {
            $e->assertEqual(1, 2, 'عدم برابری');
        });
        $t->assertTrue(str_contains($caught->getMessage(), 'عدم برابری'), 'پیام سفارشی حفظ شود');
        // بدون پیام سفارشی → پیام پیش‌فرض شامل expected/actual.
        $default = $e->assertThrows(AssertionEngineException::class, static function () use ($e): void {
            $e->assertEqual(1, 2);
        });
        $t->assertTrue(str_contains($default->getMessage(), 'expected'), 'پیام پیش‌فرض expected دارد');
        $t->assertTrue(str_contains($default->getMessage(), 'got'), 'پیام پیش‌فرض got دارد');
    });

    // assertTrue / assertFalse.
    $t->run('Assertion assertTrue/False: شکست پرتاب می‌کند', function () use ($t, $mk): void {
        $e = $mk();
        $e->assertTrue(true);
        $e->assertFalse(false);
        $t->expectException(AssertionEngineException::class, static function () use ($e): void {
            $e->assertTrue(false);
        });
        $t->expectException(AssertionEngineException::class, static function () use ($e): void {
            $e->assertFalse(true);
        });
    });

    // assertNull.
    $t->run('Assertion assertNull: null بدون پرتاب، غیر-null پرتاب', function () use ($t, $mk): void {
        $e = $mk();
        $e->assertNull(null);
        $t->expectException(AssertionEngineException::class, static function () use ($e): void {
            $e->assertNull('x');
        });
    });

    // assertInstanceOf.
    $t->run('Assertion assertInstanceOf: DateTimeInterface پذیرفته، رشته رد', function () use ($t, $mk): void {
        $e = $mk();
        $e->assertInstanceOf(\DateTimeInterface::class, new \DateTimeImmutable());
        $t->expectException(AssertionEngineException::class, static function () use ($e): void {
            $e->assertInstanceOf(\DateTimeInterface::class, 'not-a-date');
        });
    });

    // assertCount.
    $t->run('Assertion assertCount: شمارش درست پذیرفته، نادرست رد', function () use ($t, $mk): void {
        $e = $mk();
        $e->assertCount(2, [1, 2]);
        $e->assertCount(0, []);
        $t->expectException(AssertionEngineException::class, static function () use ($e): void {
            $e->assertCount(2, [1]);
        });
        $gen = (static function (): \Generator { yield 1; yield 2; })();
        $e->assertCount(2, $gen);
    });

    // assertStringContains / assertEmpty / assertArrayHasKey.
    $t->run('Assertion assertStringContains/Empty/ArrayHasKey', function () use ($t, $mk): void {
        $e = $mk();
        $e->assertStringContains('hello world', 'world');
        $e->assertEmpty('');
        $e->assertEmpty([]);
        $e->assertArrayHasKey('a', ['a' => 1]);
        $t->expectException(AssertionEngineException::class, static function () use ($e): void {
            $e->assertStringContains('hello', 'missing');
        });
        $t->expectException(AssertionEngineException::class, static function () use ($e): void {
            $e->assertEmpty('non-empty');
        });
        $t->expectException(AssertionEngineException::class, static function () use ($e): void {
            $e->assertArrayHasKey('missing', ['a' => 1]);
        });
    });

    // assertThrows: استثنای گرفته‌شده را برمی‌گرداند؛ «هیچ استثنایی» رد.
    $t->run('Assertion assertThrows: استثنا را برمی‌گرداند و «هیچ استثنایی» را رد می‌کند', function () use ($t, $mk): void {
        $e = $mk();
        $returned = $e->assertThrows(\RuntimeException::class, static function (): void {
            throw new \RuntimeException('boom');
        });
        $t->assertInstanceOf(\RuntimeException::class, $returned);
        $t->assertTrue(str_contains($returned->getMessage(), 'boom'), "string-contains");
        $t->expectException(AssertionEngineException::class, static function () use ($e): void {
            $e->assertThrows(\Exception::class, static function (): void {});
        });
        $t->expectException(AssertionEngineException::class, static function () use ($e): void {
            $e->assertThrows(\LogicException::class, static function (): void {
                throw new \RuntimeException('wrong type');
            });
        });
    });

    // گزاره‌های BC (bool).
    $t->run('Assertion گزاره‌های BC: equal/true/false/throws/contains bool برمی‌گردانند', function () use ($t, $mk): void {
        $e = $mk();
        $t->assertTrue($e->equal(1, 1));
        $t->assertFalse($e->equal(1, '1'));
        $t->assertTrue($e->true(true));
        $t->assertTrue($e->false(false));
        $t->assertTrue($e->throws(\RuntimeException::class, static function (): void {
            throw new \RuntimeException();
        }));
        $t->assertFalse($e->throws(\RuntimeException::class, static function (): void {}));
        $t->assertTrue($e->contains('hello world', 'world'));
        $t->assertFalse($e->contains('hello', ''));
    });

    // AssertionFailure VO.
    $t->run('Assertion AssertionFailure VO: describe() شامل expected/actual', function () use ($t): void {
        $f = new AssertionFailure('msg', 1, 2, '===', 'file.php', 42);
        $t->assertSame('msg', $f->message);
        $t->assertSame('===', $f->operator);
        $t->assertSame(42, $f->line);
        $t->assertTrue(str_contains($f->describe(), 'expected'), "string-contains");
        $t->assertTrue(str_contains($f->describe(), 'got'), "string-contains");
    });

    // امنیت: بدون eval/unserialize در کد موتور.
    $t->run('Assertion امنیت: بدون eval/unserialize در موتور (grep)', function () use ($t): void {
        $src = (string) file_get_contents(__DIR__ . '/../src/AssertionEngine.php');
        $t->assertFalse(str_contains($src, 'eval('), 'نباید eval داشته باشد');
        $t->assertFalse(str_contains($src, 'unserialize('), 'نباید unserialize داشته باشد');
    });
};
