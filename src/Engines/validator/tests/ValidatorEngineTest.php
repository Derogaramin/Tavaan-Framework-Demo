<?php

declare(strict_types=1);

use Tavaan\Engines\Validator\ValidatorEngine;
use Tavaan\Engines\Validator\ValidatorEngineFactory;
use Tavaan\Exception\ValidationRule\RuleExecution;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور Validator (موتور ۱۱۷، گروه ۷a).
 *
 * قواعد: required/min/max/email/int/numeric/in(,)/persianMobile + جدید:
 * string/array/boolean/url/uuid/date/confirmed/regex(auto-anchor)/between/size.
 * فایل: max KB + mime allowlist. قاعدهٔ سفارشی extend(). مولد روان make().
 * dependsOn [] (ErrorBag نوع بازگشتی، نه وابستگی بوت).
 */
return static function (TestRunner $t): void {
    $t->run('Validator factory بدون TypeError + dependsOn خالی', function () use ($t): void {
        $e = ValidatorEngineFactory::create();
        $t->assertInstanceOf(ValidatorEngine::class, $e);
        $t->assertSame([], $e->manifest()->dependsOn, 'phantom/reversed dep حذف شد');
    });

    // قواعد اصلی pass/fail.
    $t->run('Validator قواعد اصلی required/min/max/email/int/numeric/in/persianMobile', function () use ($t): void {
        $v = new ValidatorEngine();
        $bag = $v->validate(
            ['name' => 'ع', 'email' => 'بد', 'age' => 'xyz', 'role' => 'x', 'mobile' => '12'],
            [
                'name' => ['required', 'min:2'],
                'email' => ['required', 'email'],
                'age' => ['int'],
                'role' => ['in:admin,editor'],
                'mobile' => ['persianMobile'],
            ],
        );
        $t->assertTrue($bag->hasErrors());
        $t->assertSame(5, $bag->count());
        // pass case.
        $clean = $v->validate(
            ['name' => 'امیر', 'email' => 'a@b.c', 'age' => '5', 'role' => 'admin', 'mobile' => '09123456789'],
            ['name' => ['min:2'], 'email' => ['email'], 'age' => ['int'], 'role' => ['in:admin,editor'], 'mobile' => ['persianMobile']],
        );
        $t->assertFalse($clean->hasErrors());
    });

    // قواعد جدید: string/array/boolean/url/uuid/date.
    $t->run('Validator قواعد جدید string/array/boolean/url/uuid/date', function () use ($t): void {
        $v = new ValidatorEngine();
        $bag = $v->validate(
            ['s' => 5, 'a' => 'x', 'b' => 'maybe', 'u' => 'notaurl', 'id' => 'xyz', 'd' => 'notdate'],
            [
                's' => ['string'], 'a' => ['array'], 'b' => ['boolean'],
                'u' => ['url'], 'id' => ['uuid'], 'd' => ['date'],
            ],
        );
        $t->assertSame(6, $bag->count(), 'همه باید fail شوند');
        $clean = $v->validate(
            ['s' => 'ok', 'a' => [1], 'b' => 'true', 'u' => 'https://t.example', 'id' => '123e4567-e89b-12d3-a456-426614174000', 'd' => '2024-01-15'],
            ['s' => ['string'], 'a' => ['array'], 'b' => ['boolean'], 'u' => ['url'], 'id' => ['uuid'], 'd' => ['date']],
        );
        $t->assertFalse($clean->hasErrors());
    });

    // confirmed.
    $t->run('Validator confirmed (تطبیق field_confirmation)', function () use ($t): void {
        $v = new ValidatorEngine();
        $bag = $v->validate(['pw' => 'abc', 'pw_confirmation' => 'xyz'], ['pw' => ['confirmed']]);
        $t->assertTrue($bag->hasErrors());
        $clean = $v->validate(['pw' => 'abc', 'pw_confirmation' => 'abc'], ['pw' => ['confirmed']]);
        $t->assertFalse($clean->hasErrors());
    });

    // regex auto-anchored (ReDoS-safe).
    $t->run('Validator regex auto-anchored (ReDoS-safe)', function () use ($t): void {
        $v = new ValidatorEngine();
        $bag = $v->validate(['code' => '123abc'], ['code' => ['regex:\d+']]);
        $t->assertTrue($bag->hasErrors(), 'بدون لنگر \\d+ باید 123abc را رد کند (auto-anchor ^...$)');
        $clean = $v->validate(['code' => '123'], ['code' => ['regex:\d+']]);
        $t->assertFalse($clean->hasErrors());
    });

    // between + size.
    $t->run('Validator between/size', function () use ($t): void {
        $v = new ValidatorEngine();
        $bag = $v->validate(['n' => 15, 's' => 'abcd'], ['n' => ['between:1,10'], 's' => ['size:3']]);
        $t->assertSame(2, $bag->count());
        $clean = $v->validate(['n' => 5, 's' => 'abc'], ['n' => ['between:1,10'], 's' => ['size:3']]);
        $t->assertFalse($clean->hasErrors());
    });

    // قاعدهٔ ناشناخته → RuleExecution (حتی هنگام غیبت فیلد).
    $t->run('Validator قاعدهٔ ناشناخته RuleExecution پرتاب می‌کند', function () use ($t): void {
        $v = new ValidatorEngine();
        $t->expectException(RuleExecution::class, static function () use ($v): void {
            $v->validate([], ['x' => ['unknown_rule']]);
        }, 'قاعدهٔ ناشناخته باید استثنا بدهد حتی با فیلد غایب');
    });

    // فایل: اندازه بیش از حد.
    $t->run('Validator فایل اندازه بیش از حد رد می‌شود', function () use ($t): void {
        $v = new ValidatorEngine();
        $bag = $v->validateFiles(
            ['avatar' => ['name' => 'a.png', 'type' => 'image/png', 'tmp_name' => '/dev/null', 'size' => 2048, 'error' => 0]],
            ['avatar' => ['max:1']],
        );
        $t->assertSame(1, $bag->count(), 'بیش از 1KB باید رد شود');
    });

    // فایل: mime نامجاز.
    $t->run('Validator فایل mime نامجاز رد می‌شود', function () use ($t): void {
        $v = new ValidatorEngine();
        // tmp_name به فایل واقعی نیاز ندارد (fallback به فیلد type).
        $bag = $v->validateFiles(
            ['avatar' => ['name' => 'a.exe', 'type' => 'application/x-msdownload', 'tmp_name' => '/nonexistent', 'size' => 10, 'error' => 0]],
            ['avatar' => ['mime:image/png,image/jpeg']],
        );
        $t->assertSame(1, $bag->count(), 'mime نامجاز باید رد شود');
    });

    // قاعدهٔ سفارشی extend().
    $t->run('Validator قاعدهٔ سفارشی extend', function () use ($t): void {
        $v = new ValidatorEngine();
        $v->extend('even', static function (string $field, mixed $value, ?string $param, array $data, $bag): void {
            if ($value !== null && (int) $value % 2 !== 0) {
                $bag->add($field, 'فرد است — not even');
            }
        });
        $bag = $v->validate(['n' => 3], ['n' => ['even']]);
        $t->assertTrue($bag->hasErrors());
        $clean = $v->validate(['n' => 4], ['n' => ['even']]);
        $t->assertFalse($clean->hasErrors());
    });

    // مولد روان make().
    $t->run('Validator مولد روان make()->rules()->validate()', function () use ($t): void {
        $v = new ValidatorEngine();
        $bag = $v->make(['email' => 'bad'])->rules(['email' => ['required', 'email']])->validate();
        $t->assertTrue($bag->hasErrors());
        $t->assertSame(1, $bag->count(), 'required pass (present) + email fail = 1');
    });
};
