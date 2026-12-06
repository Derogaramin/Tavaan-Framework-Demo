<?php

declare(strict_types=1);

use Tavaan\Engines\Arr\ArrayEngine;
use Tavaan\Engines\Clock\ClockEngine;
use Tavaan\Engines\Date\DateEngine;
use Tavaan\Engines\Json\JsonEngine;
use Tavaan\Engines\Math\MathEngine;
use Tavaan\Engines\Number\NumberEngine;
use Tavaan\Engines\Str\StringEngine;
use Tavaan\Engines\Xml\XmlEngine;
use Tavaan\Exception\Configuration\ConfigInvalid;
use Tavaan\Exception\Engine\Boot as EngineBoot;
use Tavaan\Exception\Engine\Shutdown as EngineShutdown;
use Tavaan\Exception\Infrastructure\Json as JsonError;
use Tavaan\Exception\InfrastructureException;
use Tavaan\Tests\TestRunner;

/**
 * تست لبه‌های موتورهای utility — گام ۲ (پوشش DoD گروه ۱).
 *
 * این فایل رفتارهای guard/hardening را که در UtilityEnginesTest پوشش داده نشده‌اند
 * اعتبارسنجی می‌کند: XmlEngine پایه، empty-needle، تاریخ ISO نامعتبر،
 * timezone نامعتبر، عنصر غیرعددی در Math، شکست کدگذاری JSON، سرریز عمق XML،
 * و نگهبان انتقال حالت چرخهٔ عمر AbstractEngine.
 */

return static function (TestRunner $t): void {
    // ۱) XmlEngine — عملیات پایه (encode/decode/validate + safeTag round-trip)
    $t->run('XmlEngine: رمزگذاری/رمزگشایی/اعتبارسنجی پایه و safeTag فارسی', function () use ($t): void {
        $x = new XmlEngine();
        $x->register();
        $x->boot();
        $xml = $x->encode(['user' => ['name' => 'امیر', 'age' => 30]], 'root');
        $t->assertTrue(str_contains($xml, '<name>امیر</name>'));
        $t->assertSame(['user' => ['name' => 'امیر', 'age' => '30']], $x->decode($xml));
        $t->assertFalse($x->validate('<bad>'));
        $t->assertTrue($x->validate('<a/>'));
        $t->assertSame('engine.xml', $x->manifest()->id);
        $t->assertTrue($x->isHealthy());
        $x->shutdown();
    });

    // ۲) empty-needle هم‌خوان با PHP native (str_starts_with/ends_with/contains)
    $t->run('StringEngine: empty-needle مطابق معنای PHP native درست رفتار می‌کند', function () use ($t): void {
        $t->assertTrue(StringEngine::startsWith('hello', ''), 'str_starts_with با سوزن خالی true است');
        $t->assertTrue(StringEngine::endsWith('hello', ''));
        $t->assertTrue(StringEngine::contains('hello', ''));
        $t->assertTrue(StringEngine::startsWith('', ''));
    });

    // ۳) truncate با طول منفی → ValueError
    $t->run('StringEngine: truncate با طول منفی ValueError پرتاب می‌کند', function () use ($t): void {
        $t->expectException(\ValueError::class, static function (): void {
            StringEngine::truncate('abc', -1);
        });
    });

    // ۴) toPersianDigits نرمال‌سازی Arabic-Indic
    $t->run('StringEngine: toPersianDigits ارقام عربی/فارسی را نرمال می‌کند', function () use ($t): void {
        $t->assertSame('۴۲', StringEngine::toPersianDigits('٤٢'), 'ارقام عربی به فارسی');
        $t->assertSame('۴۲', StringEngine::toPersianDigits('۴۲'), 'فارسی round-trip');
        $t->assertSame('۱۲۴', StringEngine::toPersianDigits('12۴'), 'ترکیبی');
    });

    // ۵) ArrayEngine first/last روی آرایه شرکت‌پذیر و خالی
    $t->run('ArrayEngine: first/last خالی null و روی شرکت‌پذیر درست', function () use ($t): void {
        $t->assertNull(ArrayEngine::first([]));
        $t->assertNull(ArrayEngine::last([]));
        $assoc = ['x' => 10, 'y' => 20, 'z' => 30];
        $t->assertSame(10, ArrayEngine::first($assoc));
        $t->assertSame(30, ArrayEngine::last($assoc));
    });

    // ۶) diffDays با تاریخ ISO نامعتبر → InfrastructureException
    $t->run('DateEngine: diffDays با ورودی غیر ISO استثنای نوع‌دار پرتاب می‌کند', function () use ($t): void {
        $t->expectException(InfrastructureException::class, static function (): void {
            DateEngine::diffDays('not-a-date', '2026-12-06');
        });
        $t->expectException(InfrastructureException::class, static function (): void {
            DateEngine::diffDays('2026-13-01', '2026-12-06'); // سرریز ماه
        });
    });

    // ۷) useTimezone نامعتبر → ConfigInvalid
    $t->run('ClockEngine: timezone نامعتبر ConfigInvalid پرتاب می‌کند', function () use ($t): void {
        $clock = new ClockEngine();
        $clock->register();
        $clock->boot();
        $t->expectException(ConfigInvalid::class, static function () use ($clock): void {
            $clock->useTimezone('Invalid/Zone');
        });
        // timezone اصلی دست‌نخورده می‌ماند (Asia/Tehran)
        $t->assertSame('Asia/Tehran', $clock->now()->getTimezone()->getName());
        $clock->shutdown();
    });

    // ۸) ClockEngine با تزریق TZ سفارشی
    $t->run('ClockEngine: تزریق DateTimeZone سفارشی در سازنده پذیرفته می‌شود', function () use ($t): void {
        $clock = new ClockEngine(new \DateTimeZone('UTC'));
        $t->assertSame('UTC', $clock->now()->getTimezone()->getName());
    });

    // ۹) MathEngine: عنصر غیرعددی → InvalidArgumentException
    $t->run('MathEngine: عنصر غیرعددی در sum/average رد می‌شود', function () use ($t): void {
        $t->expectException(\InvalidArgumentException::class, static function (): void {
            MathEngine::sum([1, 'two', 3]);
        });
        $t->expectException(\InvalidArgumentException::class, static function (): void {
            MathEngine::average([1, 'x']);
        });
    });

    // ۱۰) JsonEngine: شکست کدگذاری (NAN) → Json exception
    $t->run('JsonEngine: کدگذاری NAN استثنای نوع‌دار می‌دهد (no silent failure)', function () use ($t): void {
        $t->expectException(JsonError::class, static function (): void {
            JsonEngine::encode(['x' => NAN]);
        });
    });

    // ۱۱) JsonEngine: decodeObject با flags اضافی و خروجی غیرآرایه
    $t->run('JsonEngine: decodeObject روی JSON scalar استثنای نوع‌دار می‌دهد', function () use ($t): void {
        $t->expectException(JsonError::class, static function (): void {
            JsonEngine::decodeObject('"just a string"');
        });
        $t->assertSame(['a' => 1], JsonEngine::decodeObject('{"a":1}', JSON_BIGINT_AS_STRING));
    });

    // ۱۲) XmlEngine: سرریز عمق در encode → InfrastructureException
    $t->run('XmlEngine: encode با تودرتوی > 256 استثنای سرریز عمق می‌دهد', function () use ($t): void {
        $x = new XmlEngine();
        $x->register();
        $x->boot();
        $deep = 'leaf';
        for ($i = 0; $i < 260; $i++) {
            $deep = ['child' => $deep];
        }
        $t->expectException(InfrastructureException::class, static function () use ($x, $deep): void {
            $x->encode($deep);
        });
        $x->shutdown();
    });

    // ۱۳) XmlEngine: سرریز عمق در decode → InfrastructureException
    $t->run('XmlEngine: decode با XML تودرتوی > 256 استثنای سرریز عمق می‌دهد', function () use ($t): void {
        $x = new XmlEngine();
        $x->register();
        $x->boot();
        $xml = '<root>' . str_repeat('<a>', 260) . 'x' . str_repeat('</a>', 260) . '</root>';
        $t->expectException(InfrastructureException::class, static function () use ($x, $xml): void {
            $x->decode($xml);
        });
        $x->shutdown();
    });

    // ۱۴) XmlEngine: decode XML نامعتبر → InfrastructureException با context length/snippet
    $t->run('XmlEngine: decode روی XML شکسته استثنای نوع‌دار می‌دهد', function () use ($t): void {
        $x = new XmlEngine();
        $x->register();
        $x->boot();
        $e = $t->expectException(InfrastructureException::class, static function () use ($x): void {
            $x->decode('<broken><');
        });
        $ctx = $e->context();
        $t->assertTrue(isset($ctx['length']) && isset($ctx['snippet']), 'context شامل length و snippet است');
        $x->shutdown();
    });

    // ۱۵) NumberEngine/MathEngine clamp یکپارچه (منبع واحد)
    $t->run('Number/Math: clamp یکپارچه است و MathEngine به NumberEngine واگذار می‌کند', function () use ($t): void {
        $t->assertSame(NumberEngine::clamp(99, 0, 10), MathEngine::clamp(99, 0, 10));
        $t->assertSame([0, 5, 10], MathEngine::clampAll([-1, 5, 11], 0, 10));
    });

    // ۱۶) state-transition guard در AbstractEngine
    $t->run('AbstractEngine: boot بدون register و boot دوبار استثنای EngineBoot می‌دهد', function () use ($t): void {
        $e = new StringEngine();
        $t->expectException(EngineBoot::class, static function () use ($e): void {
            $e->boot(); // بدون register
        });

        $e2 = new StringEngine();
        $e2->register();
        $e2->boot();
        $t->expectException(EngineBoot::class, static function () use ($e2): void {
            $e2->boot(); // boot دوبار
        });
    });

    // ۱۷) shutdown بدون boot → EngineShutdown
    $t->run('AbstractEngine: shutdown بدون boot استثنای EngineShutdown می‌دهد', function () use ($t): void {
        $e = new NumberEngine();
        $e->register();
        $t->expectException(EngineShutdown::class, static function () use ($e): void {
            $e->shutdown();
        });
    });
};
