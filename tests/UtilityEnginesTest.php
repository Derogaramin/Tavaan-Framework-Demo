<?php

declare(strict_types=1);

use Tavaan\Engines\Utility\ArrayEngine;
use Tavaan\Engines\Utility\ClockEngine;
use Tavaan\Engines\Utility\DateEngine;
use Tavaan\Engines\Utility\JsonEngine;
use Tavaan\Engines\Utility\MathEngine;
use Tavaan\Engines\Utility\NumberEngine;
use Tavaan\Engines\Utility\StringEngine;
use Tavaan\Exception\Infrastructure\Json as JsonError;
use Tavaan\Tests\TestRunner;

/**
 * تست منطق کاربردی موتورهای utility — گام ۲.
 */

return static function (TestRunner $t): void {
    $t->run('موتور String: پیشوند/پسوند/شامل/برش/اسلاگ/ارقام', function () use ($t): void {
        $t->assertTrue(StringEngine::startsWith('سلام دنیا', 'سلا'));
        $t->assertTrue(StringEngine::endsWith('hello.txt', '.txt'));
        $t->assertTrue(StringEngine::contains('فریمورک توان', 'توان'));
        $t->assertSame('سلا…', StringEngine::truncate('سلام دنیای بزرگ', 3), 'mb-safe: سه نویسهٔ اول + پسوند');
        $t->assertSame('tavaan-framework', StringEngine::slug('Tavaan Framework!'));
        $t->assertSame('قیمت: ۱۲۰ هزار', StringEngine::toPersianDigits('قیمت: 120 هزار'));
        $t->assertSame('عدد 42', StringEngine::toEnglishDigits('عدد ۴۲'));
    });

    $t->run('موتور Array: دسترسی نقطه‌دار و only/except', function () use ($t): void {
        $arr = ['app' => ['name' => 'Tavaan', 'locales' => ['fa', 'en']], 'debug' => true];
        $t->assertSame('Tavaan', ArrayEngine::dotGet($arr, 'app.name'));
        $t->assertSame(['fa', 'en'], ArrayEngine::dotGet($arr, 'app.locales'));
        $t->assertTrue(ArrayEngine::dotHas($arr, 'app.name'));
        $t->assertFalse(ArrayEngine::dotHas($arr, 'app.missing'));
        $t->assertSame('d', ArrayEngine::dotGet($arr, 'app.missing', 'd'));
        $t->assertSame($arr['app'], ArrayEngine::first($arr), 'اولین مقدار کلید app است');
        $t->assertSame(true, ArrayEngine::last($arr));
        $t->assertSame(['debug' => true], ArrayEngine::only($arr, ['debug', 'nope']));
        $t->assertSame(['app' => $arr['app']], ArrayEngine::except($arr, ['debug']));
    });

    $t->run('موتور Number: clamp/between/percent/round', function () use ($t): void {
        $t->assertSame(5, NumberEngine::clamp(5, 0, 10));
        $t->assertSame(0, NumberEngine::clamp(-3, 0, 10));
        $t->assertSame(10, NumberEngine::clamp(99, 0, 10));
        $t->assertTrue(NumberEngine::between(4, 1, 5));
        $t->assertFalse(NumberEngine::between(6, 1, 5));
        $t->assertSame(50.0, NumberEngine::percent(50, 100));
        $t->assertSame(0.0, NumberEngine::percent(10, 0), 'تقسیم بر صفر محافظت‌شده');
        $t->assertSame(3.14, NumberEngine::roundTo(3.14159, 2));
        $t->assertTrue(NumberEngine::isEven(42));
    });

    $t->run('موتور Math: sum/average/clampAll', function () use ($t): void {
        $t->assertSame(6, MathEngine::sum([1, 2, 3]));
        $t->assertSame(2.0, MathEngine::average([1, 2, 3]));
        $t->assertSame(0.0, MathEngine::average([]), 'میانگین خالی بدون تقسیم بر صفر');
        $t->assertSame([0, 5, 10], MathEngine::clampAll([-1, 5, 11], 0, 10));
    });

    $t->run('موتور Clock: زمان قابل قفل برای تست قطعی', function () use ($t): void {
        $clock = new ClockEngine();
        $clock->register();
        $clock->boot();
        $t->assertFalse($clock->isFrozen());
        $tsBefore = $clock->timestamp();

        $moment = new \DateTimeImmutable('2026-12-05 10:00:00', new \DateTimeZone('Asia/Tehran'));
        $clock->freezeAt($moment);
        $t->assertTrue($clock->isFrozen());
        $t->assertSame($moment->format('Y-m-d H:i'), $clock->now()->format('Y-m-d H:i'));
        $t->assertSame($moment->getTimestamp(), $clock->timestamp());
        $t->assertTrue($clock->timestamp() === $moment->getTimestamp(), 'زمان قفل‌شده ثابت است و با tsBefore تفاوت رفتاری ندارد');

        $clock->unfreeze();
        $t->assertFalse($clock->isFrozen());
        $t->assertTrue($clock->timestamp() >= $tsBefore, 'پس از آزادسازی زمان پیش می‌رود');
        $clock->shutdown();
    });

    $t->run('موتور Date: قالب‌بندی و اختلاف روز با ساعت تزریق‌شده', function () use ($t): void {
        $clock = new ClockEngine();
        $clock->freezeAt(new \DateTimeImmutable('2026-12-05', new \DateTimeZone('Asia/Tehran')));
        $t->assertSame('2026-12-05', DateEngine::isoToday($clock));
        $t->assertSame('2026', DateEngine::format($clock, 'Y'));
        $t->assertSame(5, DateEngine::diffDays('2026-12-01', '2026-12-06'));
        $t->assertSame(-3, DateEngine::diffDays('2026-12-04', '2026-12-01'));
    });

    $t->run('موتور JSON: کدگذاری/کدگشایی دوزبانه و شکست بدون silent failure', function () use ($t): void {
        $data = ['name' => 'توان', 'version' => '0.1.0'];
        $json = JsonEngine::encode($data);
        $t->assertTrue(str_contains($json, 'توان'), 'یونیکد escape نشود');
        $t->assertSame($data, JsonEngine::decodeObject($json));
        $t->assertTrue(JsonEngine::isValid('{"a":1}'));
        $t->assertFalse(JsonEngine::isValid('{bad json}'));

        $t->expectException(JsonError::class, static function (): void {
            JsonEngine::decodeObject('{broken');
        }, 'کدگشایی شکسته باید استثنای نوع‌دار بدهد');
    });
};
