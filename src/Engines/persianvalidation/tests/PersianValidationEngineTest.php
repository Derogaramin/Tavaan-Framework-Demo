<?php

declare(strict_types=1);

use Tavaan\Engines\ErrorBag\ErrorBagEngine;
use Tavaan\Engines\PersianValidation\Exceptions\PersianValidationEngineException;
use Tavaan\Engines\PersianValidation\Iban;
use Tavaan\Engines\PersianValidation\Melli;
use Tavaan\Engines\PersianValidation\Mobile;
use Tavaan\Engines\PersianValidation\PersianValidationEngine;
use Tavaan\Engines\PersianValidation\PersianValidationEngineFactory;
use Tavaan\Engines\PersianValidation\PostalCode;
use Tavaan\Engines\Str\StringEngine;
use Tavaan\Engines\Validator\ValidatorEngine;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $mk = static fn () => new PersianValidationEngine(new StringEngine());

    $t->run('PersianValidation مانیفست + dependsOn (engine.string)', function () use ($t, $mk): void {
        $e = $mk();
        $m = $e->manifest();
        $t->assertSame('engine.persian-validation', $m->id);
        $t->assertSame(['engine.string'], $m->dependsOn);
    });

    $t->run('PersianValidation nationalId (melli) چک‌سام + Arabic/Persian digits', function () use ($t, $mk): void {
        $v = $mk();
        $t->assertTrue($v->nationalId('1234567891'), 'کدملی معتبر باید پذیرفته شود');
        $t->assertFalse($v->nationalId('1234567890'), 'کدملی نامعتبر باید رد شود');
        $t->assertFalse($v->nationalId('12345'), 'کدملی کوتاه');
        $t->assertFalse($v->nationalId('1111111111'), 'کدملی همه‌یکسان');
        $t->assertTrue($v->nationalId('۱۲۳۴۵۶۷۸۹۱'), 'ارقام فارسی باید پذیرفته شوند');
    });

    $t->run('PersianValidation iban (IRIBAN) mod-97', function () use ($t, $mk): void {
        $v = $mk();
        // IRIBAN معتبر بر اساس الگوریتم mod-97 حفظ‌شده (check=90).
        $t->assertTrue($v->iban('IR900540011880012345678901'), 'IRIBAN معتبر');
        $t->assertFalse($v->iban('IR820540011880012345678901'), 'رقم کنترل نادرست');
        $t->assertFalse($v->iban('IR123'), 'کوتاه');
    });

    $t->run('PersianValidation mobile سفت‌تر — رقم سوم اپراتور', function () use ($t, $mk): void {
        $v = $mk();
        $t->assertTrue($v->mobile('09123456789'), 'موبایل معتبر');
        $t->assertFalse($v->mobile('0912345678'), 'کوتاه');
        $t->assertFalse($v->mobile('09012345678'), 'رقم سوم ۰ نامعتبر (پیشوند اپراتور)');
        $t->assertFalse($v->mobile('12345'));
        $t->assertTrue($v->mobile('+989123456789'), 'با پیشوند +98');
    });

    $t->run('PersianValidation postalCode', function () use ($t, $mk): void {
        $v = $mk();
        $t->assertTrue($v->postalCode('1234567890'));
        $t->assertFalse($v->postalCode('0123456789'), 'آغاز با صفر');
        $t->assertFalse($v->postalCode('1111111111'), 'همه‌یکسان');
        $t->assertFalse($v->postalCode('12345'));
    });

    $t->run('PersianValidation VOs اعتبارسنجی هنگام ساخت', function () use ($t, $mk): void {
        $v = $mk();
        $t->expectException(PersianValidationEngineException::class, static function () use ($v): void {
            new Melli('12345', $v);
        });
        $t->assertTrue((new Melli('1234567891', $v))->value === '1234567891');
        $t->expectException(PersianValidationEngineException::class, static function () use ($v): void {
            new PostalCode('123', $v);
        });
        $t->assertTrue((new PostalCode('1234567890', $v))->value === '1234567890');
        $t->expectException(PersianValidationEngineException::class, static function () use ($v): void {
            new Iban('IR123', $v);
        });
        $t->expectException(PersianValidationEngineException::class, static function () use ($v): void {
            new Mobile('123', $v);
        });
    });

    $t->run('PersianValidation registerRules با ValidatorEngine', function () use ($t, $mk): void {
        $v = $mk();
        $validator = new ValidatorEngine();
        $v->registerRules($validator);
        $bag = $validator->validate(['m' => '09123456789'], ['m' => ['mobile']]);
        $t->assertSame(0, $bag->count(), 'موبایل معتبر → کیسهٔ خالی');
        $bad = $validator->validate(['m' => '09012345678'], ['m' => ['mobile']]);
        $t->assertTrue($bad->count() > 0, 'موبایل نامعتبر → خطا');
        $bagMelli = $validator->validate(['n' => '1234567891'], ['n' => ['melli']]);
        $t->assertSame(0, $bagMelli->count());
    });

    $t->run('PersianValidation factory create(StringEngine)', function () use ($t): void {
        $e = PersianValidationEngineFactory::create(new StringEngine());
        $t->assertTrue($e instanceof PersianValidationEngine);
    });
};
