<?php

declare(strict_types=1);

use Tavaan\Engines\PersianAddress\Address;
use Tavaan\Engines\PersianAddress\Exceptions\PersianAddressEngineException;
use Tavaan\Engines\PersianAddress\PersianAddressEngine;
use Tavaan\Engines\PersianAddress\PersianAddressEngineFactory;
use Tavaan\Engines\PersianAddress\Province;
use Tavaan\Engines\PersianValidation\PersianValidationEngine;
use Tavaan\Engines\Str\StringEngine;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $mk = static fn () => new PersianAddressEngine(new PersianValidationEngine(new StringEngine()));

    $t->run('PersianAddress مانیفست + dependsOn (engine.persian-validation)', function () use ($t, $mk): void {
        $e = $mk();
        $m = $e->manifest();
        $t->assertSame('engine.persian-address', $m->id);
        $t->assertSame(['engine.persian-validation'], $m->dependsOn);
    });

    $t->run('PersianAddress ctor الزامی (رفع anti-pattern ?? new …)', function () use ($t, $mk): void {
        // بدون PersianValidation نباید ساخته شود — TypeError هنگام حذف آرگومان.
        $e = $mk();
        $t->assertTrue($e->validation() instanceof PersianValidationEngine);
    });

    $t->run('PersianAddress format + validatePostal (بدون fallback)', function () use ($t, $mk): void {
        $a = $mk();
        $t->assertSame('تهران، تهران، ولیعصر، ۱۲۳۴۵۶۷۸۹۰', $a->format([
            'province' => 'تهران', 'city' => 'تهران', 'street' => 'ولیعصر', 'postal' => '۱۲۳۴۵۶۷۸۹۰',
        ]));
        $t->assertTrue($a->validatePostal('1234567890'));
        $t->assertFalse($a->validatePostal('12345'));
    });

    $t->run('PersianAddress Province enum (۳۱ استان) + isValidName', function () use ($t): void {
        $t->assertSame(31, count(Province::cases()));
        $t->assertTrue(Province::isValidName('تهران'));
        $t->assertTrue(Province::isValidName('اصفهان'));
        $t->assertFalse(Province::isValidName('xyz'));
    });

    $t->run('PersianAddress Address VO اعتبارسنجی هنگام ساخت', function () use ($t, $mk): void {
        $v = $mk()->validation();
        $t->expectException(PersianAddressEngineException::class, static function () use ($v): void {
            new Address('xyz', 'تهران', 'ولیعصر', '123', validation: $v);
        }, 'استان نامعتبر');
        $t->expectException(PersianAddressEngineException::class, static function () use ($v): void {
            new Address('تهران', 'تهران', 'ولیعصر', '123', validation: $v);
        }, 'کدپستی نامعتبر');
        $addr = new Address('تهران', 'تهران', 'ولیعصر', '1234567890', validation: $v);
        $t->assertSame('تهران', $addr->province);
    });

    $t->run('PersianAddress factory create(PersianValidation) بدون new دستی', function () use ($t): void {
        $v = new PersianValidationEngine(new StringEngine());
        $e = PersianAddressEngineFactory::create($v);
        $t->assertTrue($e instanceof PersianAddressEngine);
    });
};
