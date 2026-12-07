<?php

declare(strict_types=1);

use Tavaan\Engines\Password\Argon2Params;
use Tavaan\Engines\Password\PasswordEngine;
use Tavaan\Engines\Password\PasswordEngineFactory;
use Tavaan\Exception\Security\Password as PasswordException;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور Password (موتور ۲۳).
 *
 * پوشش: hash/verify Argon2id، needsRehash (مهاجرت BCRYPT→Argon2id)، isStrong
 * (≥۱۰ نویسه + ≥۳ کلاس)، رد رمز خالی، افت پارامترها، شناسه‌های مانیفست.
 *
 * نکته: برای سرعت تست، از Argon2Params کم‌هزینه استفاده می‌شود؛ یک تست جدا
 * پیش‌فرض‌های OWASP را روی Argon2Params جدید تأیید می‌کند.
 */

return static function (TestRunner $t): void {
    $fast = new Argon2Params(memoryCost: 1024, timeCost: 1, threads: 1);

    $t->run('Password hash/verify Argon2id دور کامل', function () use ($t, $fast): void {
        $p = new PasswordEngine($fast);
        $plain = 'Correct-Battery-123';
        $hash = $p->hash($plain);
        $t->assertTrue(str_starts_with($hash, '$argon2id$'), 'هش باید با $argon2id$ شروع شود');
        $t->assertTrue($p->verify($plain, $hash), 'verify با رمز درست باید true');
        $t->assertFalse($p->verify('wrong', $hash), 'verify با رمز غلط باید false');
        $t->assertFalse($p->verify(strtolower($plain), $hash), 'verify به بزرگی/کوچکی حساس است');
    });

    $t->run('Password needsRehash: BCRYPT قدیمی → true، Argon2id جدید → false', function () use ($t, $fast): void {
        $p = new PasswordEngine($fast);
        $legacyBcrypt = password_hash('legacy', \PASSWORD_BCRYPT);
        $t->assertTrue($p->needsRehash($legacyBcrypt), 'هش BCRYPT قدیمی باید نیاز به rehash داشته باشد');
        $freshArgon = $p->hash('fresh');
        $t->assertFalse($p->needsRehash($freshArgon), 'هش Argon2id تازه نباید نیاز به rehash داشته باشد');
    });

    $t->run('Password isStrong: ≥۱۰ نویسه + ≥۳ کلاس می‌پذیرد، کوتاه/ضعیف رد', function () use ($t): void {
        $p = new PasswordEngine();
        // قوی: ۳ کلاس
        $t->assertTrue($p->isStrong('Abcdefghij1'), '۱۱ نویسه با ۳ کلاس باید قوی');
        $t->assertTrue($p->isStrong('Abc!2345xyz'), 'نماد + حرف + رقم = ۳ کلاس، قوی');
        // ضعیف: کوتاه
        $t->assertFalse($p->isStrong('Ab1'), 'کوتاه باید ضعیف');
        // ضعیف: ۱۰ نویسه اما فقط ۱ کلاس
        $t->assertFalse($p->isStrong('aaaaaaaaaa'), 'تک‌کلاس باید ضعیف');
        // ضعیف: خالی
        $t->assertFalse($p->isStrong(''), 'خالی باید ضعیف');
    });

    $t->run('Password hash خالی → Security\Password', function () use ($t, $fast): void {
        $p = new PasswordEngine($fast);
        $t->expectException(PasswordException::class, static function () use ($p): void {
            $p->hash('');
        }, 'هش رمز خالی باید استثنا بدهد');
    });

    $t->run('Password پارامترهای Argon2id افت می‌کنند (password_get_info)', function () use ($t): void {
        $custom = new Argon2Params(memoryCost: 2048, timeCost: 2, threads: 1);
        $p = new PasswordEngine($custom);
        $hash = $p->hash('params-check');
        $info = password_get_info($hash);
        $t->assertSame(\PASSWORD_ARGON2ID, $info['algo'], 'الگوریتم باید Argon2id باشد');
        $t->assertSame('argon2id', $info['algoName']);
        $t->assertSame(2048, $info['options']['memory_cost'], 'memory_cost افت کرده');
        $t->assertSame(2, $info['options']['time_cost'], 'time_cost افت کرده');
    });

    $t->run('Password Argon2Params پیش‌فرض OWASP', function () use ($t): void {
        $defaults = new Argon2Params();
        $t->assertSame(65536, $defaults->memoryCost, 'پیش‌فرض OWASP memory_cost=64 MiB');
        $t->assertSame(4, $defaults->timeCost, 'پیش‌فرض OWASP time_cost=4');
        $t->assertSame(1, $defaults->threads, 'پیش‌فرض OWASP threads=1');
        $arr = $defaults->toArray();
        $t->assertSame(['memory_cost' => 65536, 'time_cost' => 4, 'threads' => 1], $arr);
    });

    $t->run('PasswordEngine مانیفست + بدون وابستگی (phantom dep حذف)', function () use ($t): void {
        $p = PasswordEngineFactory::create();
        $m = $p->manifest();
        $t->assertSame('engine.password', $m->id);
        $t->assertSame('0.1.0', $m->version);
        $t->assertSame('security', $m->group);
        $t->assertSame(320, $m->phase);
        $t->assertSame([], $m->dependsOn, 'Password وابستگی ندارد (phantom engine.hashing حذف شد)');
    });
};
