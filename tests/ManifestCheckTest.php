<?php

declare(strict_types=1);

use Tavaan\Exception\Manifest\Conflict;
use Tavaan\Exception\Manifest\Schema;
use Tavaan\Manifest\Check;
use Tavaan\Manifest\Reader;
use Tavaan\Tests\TestRunner;

/**
 * تست اعتبارسنج شمای مانیفست — DoD گام ۱، معیار ۳:
 * «طرح‌وارهٔ مانیفست ماشین‌خوان اعتبارسنجی می‌شود».
 *
 * مانیفست مرجع: engine.errorhandler از سند رسمی (17-machine-readable.md).
 */

/** @var array<string, mixed> $validManifest */
$validManifest = [
    'id' => 'engine.errorhandler',
    'name' => 'ErrorHandler',
    'persian_name' => 'مدیریت خطا',
    'contract' => 'EngineContract',
    'number' => 1,
    'layer' => 0,
    'phase' => 0,
    'group' => 'kernel',
    'profile' => ['shared', 'full'],
    'survival' => 'vital',
    'depends_on' => [],
    'swappable' => false,
    'min_implementations' => 1,
];

return static function (TestRunner $t) use ($validManifest): void {
    // ۱) مانیفست مرجع سند رسمی کاملاً معتبر است
    $t->run('مانیفست مرجع engine.errorhandler معتبر است', function () use ($t, $validManifest): void {
        $t->assertSame([], Check::validate($validManifest));
        Check::assertValid($validManifest); // نباید استثنا پرتاب کند
        $t->assertTrue(true);
    });

    // ۲) هر کد خطای جدول سند درست تشخیص داده می‌شود
    $cases = [
        'MANIFEST_ID_INVALID' => ['id' => ''],
        'MANIFEST_CONTRACT_INVALID' => ['contract' => ''],
        'MANIFEST_PROFILE_INVALID' => ['profile' => []],
        'MANIFEST_SURVIVAL_INVALID' => ['survival' => 'sometimes'],
        'MANIFEST_SWAPPABLE_INVALID' => ['swappable' => 'yes'],
        'MANIFEST_MIN_IMPL_INVALID' => ['min_implementations' => 0],
        'MANIFEST_LAYER_INVALID' => ['layer' => -1],
    ];

    $t->run('هر نقض شما با کد خطای مشخص گزارش می‌شود', function () use ($t, $validManifest, $cases): void {
        foreach ($cases as $expectedCode => $override) {
            $broken = array_merge($validManifest, $override);
            $errors = Check::validate($broken);
            $t->assertTrue(
                in_array($expectedCode, $errors, true),
                sprintf('کد %s برای نقض %s گزارش نشد (گزارش‌شده: %s)', $expectedCode, json_encode($override), implode(',', $errors)),
            );
        }
    });

    // ۳) depends_on نامعتبر
    $t->run('وابستگی نامعتبر با MANIFEST_DEPS_INVALID گزارش می‌شود', function () use ($t, $validManifest): void {
        $broken = array_merge($validManifest, ['depends_on' => ['']]);
        $t->assertTrue(in_array(Check::MANIFEST_DEPS_INVALID, Check::validate($broken), true));
    });

    // ۴) assertValid استثنای برگهٔ Schema را پرتاب می‌کند
    $t->run('assertValid استثنای Tavaan\Exception\Manifest\Schema پرتاب می‌کند', function () use ($t, $validManifest): void {
        $broken = array_merge($validManifest, ['id' => '']);
        $e = $t->expectException(Schema::class, static fn (): never => Check::assertValid($broken));
        $t->assertTrue(str_contains($e->getMessage(), 'MANIFEST_ID_INVALID'));
    });

    // ۵) تشخیص چرخهٔ وابستگی — الزامی پیش از بوت
    $t->run('چرخهٔ وابستگی با MANIFEST_DEPS_CYCLE تشخیص داده می‌شود', function () use ($t): void {
        $graph = [
            'engine.a' => ['engine.b'],
            'engine.b' => ['engine.c'],
            'engine.c' => ['engine.a'],
        ];
        $cycles = Check::findCycles($graph);
        $t->assertSame(1, count($cycles), 'باید دقیقاً یک چرخه گزارش شود');

        $e = $t->expectException(Conflict::class, static fn (): never => Check::assertNoCycle($graph));
        $t->assertTrue(str_contains($e->getMessage(), 'MANIFEST_DEPS_CYCLE'));
    });

    // ۶) گراف بدون چرخه سبز است
    $t->run('گراف خطی بدون چرخه سبز است', function () use ($t): void {
        $graph = [
            'engine.errorhandler' => [],
            'engine.autoloader' => ['engine.errorhandler'],
            'engine.config' => ['engine.autoloader'],
        ];
        $t->assertSame([], Check::findCycles($graph));
        Check::assertNoCycle($graph);
        $t->assertTrue(true);
    });

    // ۷) خوانندهٔ مرکزی: کش، اعتبارسنجی اجباری و NotFound
    $t->run('خوانندهٔ مرکزی مانیفست کش و اعتبارسنجی اجباری دارد', function () use ($t, $validManifest): void {
        Reader::reset();
        Reader::register($validManifest);

        $loaded = Reader::load('engine.errorhandler');
        $t->assertSame('ErrorHandler', $loaded['name']);

        // بار دوم از کش خوانده می‌شود (رفتار یکسان)
        $again = Reader::load('engine.errorhandler');
        $t->assertSame($loaded, $again);
        $t->assertSame(['engine.errorhandler'], Reader::loadedIds());

        $t->expectException(\Tavaan\Exception\Manifest\NotFound::class, static function (): void {
            Reader::load('engine.missing');
        }, 'شناسهٔ ثبت‌نشده باید NotFound بدهد');

        // مانیفست خراب از ورود به کش بازمی‌ماند
        Reader::register(array_merge($validManifest, ['id' => 'engine.broken', 'survival' => 'maybe']));
        $t->expectException(Schema::class, static function (): void {
            Reader::load('engine.broken');
        }, 'مانیفست نقض شما نباید بارگذاری شود');

        Reader::reset();
    });
};
