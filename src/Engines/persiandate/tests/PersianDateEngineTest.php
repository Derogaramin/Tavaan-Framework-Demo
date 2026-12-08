<?php

declare(strict_types=1);

use Tavaan\Engines\Clock\ClockEngine;
use Tavaan\Engines\PersianDate\Exceptions\PersianDateEngineException;
use Tavaan\Engines\PersianDate\JalaliDate;
use Tavaan\Engines\PersianDate\PersianDateEngine;
use Tavaan\Engines\PersianDate\PersianDateEngineFactory;
use Tavaan\Engines\PersianDate\PersianMonth;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $mk = static fn () => new PersianDateEngine(new ClockEngine());

    $t->run('PersianDate مانیفست + dependsOn (engine.clock)', function () use ($t, $mk): void {
        $e = $mk();
        $m = $e->manifest();
        $t->assertSame('engine.persian-date', $m->id);
        $t->assertSame(['engine.clock'], $m->dependsOn);
    });

    $t->run('PersianDate نقاط شناخته‌شدهٔ جلالی (الگوریتم صحیح حفظ)', function () use ($t, $mk): void {
        $d = $mk();
        $t->assertSame([1402, 10, 11], $d->gregorianToJalali(2024, 1, 1), '2024-01-01 → 1402/10/11');
        $t->assertSame([1403, 1, 1], $d->gregorianToJalali(2024, 3, 20), '2024-03-20 → 1403/01/01 (نوروز)');
        $t->assertSame([1403, 10, 11], $d->gregorianToJalali(2024, 12, 31), '2024-12-31 → 1403/10/11');
        $t->assertSame([1404, 1, 1], $d->gregorianToJalali(2025, 3, 21), 'نوروز ۱۴۰۴');
    });

    $t->run('PersianDate کبیسه (چرخهٔ ۳۳ساله)', function () use ($t, $mk): void {
        $d = $mk();
        $t->assertTrue($d->isLeap(1403), '۱۴۰۳ کبیسه');
        $t->assertFalse($d->isLeap(1404), '۱۴۰۴ کبیسه نیست');
    });

    $t->run('PersianDate JalaliDate VO اعتبارسنجی هنگام ساخت', function () use ($t): void {
        $t->assertTrue((new JalaliDate(1403, 12, 30))->jd === 30, 'روز کبیسهٔ ۱۴۰۳/۱۲/۳۰ معتبر');
        $t->expectException(PersianDateEngineException::class, static function (): void {
            new JalaliDate(1403, 13, 1);
        }, 'ماه ۱۳ نامعتبر');
        $t->expectException(PersianDateEngineException::class, static function (): void {
            new JalaliDate(1404, 12, 30);
        }, '۱۴۰۴ کبیسه نیست → ۱۲/۳۰ نامعتبر');
    });

    $t->run('PersianDate DateTime I/O + round-trip', function () use ($t, $mk): void {
        $d = $mk();
        $j = $d->toJalali(new \DateTimeImmutable('2024-01-01'));
        $t->assertSame([1402, 10, 11], $j->toArray());
        $back = $d->toGregorian(1402, 10, 11);
        $t->assertSame('2024-01-01', $back->format('Y-m-d'), 'round-trip');
    });

    $t->run('PersianDate format/formatPersian + PersianMonth', function () use ($t, $mk): void {
        $d = $mk();
        $t->assertSame('۱۴۰۴/۰۱/۰۱', $d->format(1404, 1, 1));
        $t->assertSame('۱ فروردین ۱۴۰۴', $d->formatPersian(1404, 1, 1));
        $t->assertSame('فروردین', PersianMonth::fromNumber(1));
        $t->assertSame('اسفند', PersianMonth::fromNumber(12));
    });

    $t->run('PersianDate today() از Clock (freezable)', function () use ($t): void {
        $clock = new ClockEngine();
        $clock->freezeAt(new \DateTimeImmutable('2025-03-21'));
        $d = new PersianDateEngine($clock);
        $t->assertSame([1404, 1, 1], $d->today());
        $clock->unfreeze();
    });

    $t->run('PersianDate bounds validation — gm=13 پرتاب', function () use ($t, $mk): void {
        $d = $mk();
        $t->expectException(PersianDateEngineException::class, static function () use ($d): void {
            $d->gregorianToJalali(2024, 13, 1);
        });
        $t->expectException(PersianDateEngineException::class, static function () use ($d): void {
            $d->jalaliToGregorian(1403, 13, 1);
        });
    });

    $t->run('PersianDate round-trip برای ۲۰ تاریخ تصادفی', function () use ($t, $mk): void {
        $d = $mk();
        for ($i = 0; $i < 20; $i++) {
            $gy = 2000 + random_int(0, 25);
            $gm = random_int(1, 12);
            $gd = random_int(1, 28);
            $dt = new \DateTimeImmutable(sprintf('%04d-%02d-%02d', $gy, $gm, $gd));
            $j = $d->toJalali($dt);
            $back = $d->toGregorian($j->jy, $j->jm, $j->jd);
            $t->assertSame($dt->format('Y-m-d'), $back->format('Y-m-d'), 'round-trip ' . $dt->format('Y-m-d'));
        }
    });

    $t->run('PersianDate factory create(ClockEngine)', function () use ($t): void {
        $e = PersianDateEngineFactory::create(new ClockEngine());
        $t->assertTrue($e instanceof PersianDateEngine);
    });
};
