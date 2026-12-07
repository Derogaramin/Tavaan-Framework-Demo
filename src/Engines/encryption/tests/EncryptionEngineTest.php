<?php

declare(strict_types=1);

use Tavaan\Engines\Encryption\EncryptionEngine;
use Tavaan\Engines\Encryption\EncryptionEngineFactory;
use Tavaan\Engines\Hashing\HashingEngine;
use Tavaan\Exception\Security\Encryption as EncryptionException;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور Encryption (موتور ۲۱).
 *
 * پوشش: رفت‌وبرگشت (شامل متن‌خالی/فارسی/null-byte/۴KB)، تصادفی بودن IV،
 * رد دستکاری، AAD (بستن به کانتکست)، رد قبل از تنظیم کلید، سلامت،
 * ساختار iv(12)+tag(16) در هر بار، قطعیت HKDF از طریق keyId.
 */

return static function (TestRunner $t): void {
    $mkEngine = function (): EncryptionEngine {
        $h = new HashingEngine();
        $e = new EncryptionEngine($h);
        $e->useKeyHex(str_repeat('ab', 32));

        return $e;
    };

    $t->run('Encryption رفت‌وبرگشت برای متن‌های متنوع (خالی/فارسی/null-byte/۴KB)', function () use ($t, $mkEngine): void {
        $e = $mkEngine();
        $cases = ['', 'a', str_repeat('x', 4096), 'متن فارسی', "null\0byte"];
        foreach ($cases as $plain) {
            $cipher = $e->encrypt($plain);
            $t->assertSame($plain, $e->decrypt($cipher), 'رفت‌وبرگشت باید برای: ' . bin2hex($plain));
        }
    });

    $t->run('Encryption دو بار encrypt متن یکسان → متفاوت (تصادفی بودن IV)', function () use ($t, $mkEngine): void {
        $e = $mkEngine();
        $plain = 'same-plaintext';
        $c1 = $e->encrypt($plain);
        $c2 = $e->encrypt($plain);
        $t->assertFalse($c1 === $c2, 'IV تصادفی باید دو متن‌رمز متفاوت تولید کند');
        // هر دو قابل رمزگشایی
        $t->assertSame($plain, $e->decrypt($c1));
        $t->assertSame($plain, $e->decrypt($c2));
    });

    $t->run('Encryption رد بار دستکاری‌شده', function () use ($t, $mkEngine): void {
        $e = $mkEngine();
        $cipher = $e->encrypt('secret');
        // دستکاری بایت آخر tag/cipher
        $raw = base64_decode($cipher, true);
        $tampered = base64_encode(substr($raw, 0, -1) . chr((ord(substr($raw, -1)) ^ 0xff)));
        $t->expectException(EncryptionException::class, static function () use ($e, $tampered): void {
            $e->decrypt($tampered);
        }, 'بار دستکاری‌شده باید رد شود');
    });

    $t->run('Encryption AAD: کانتکست درست می‌پذیرد، کانتکست غلط رد می‌شود', function () use ($t, $mkEngine): void {
        $e = $mkEngine();
        $payload = $e->encrypt('body', 'user-42');
        $t->assertSame('body', $e->decrypt($payload, 'user-42'), 'AAD درست باید رمزگشایی کند');
        $t->expectException(EncryptionException::class, static function () use ($e, $payload): void {
            $e->decrypt($payload, 'user-99');
        }, 'AAD نادرست باید رد شود (بستن به کانتکست)');
    });

    $t->run('Encryption رد قبل از تنظیم کلید + سلامت', function () use ($t): void {
        $h = new HashingEngine();
        $e = new EncryptionEngine($h);
        $e->register();
        $e->boot();
        $t->assertFalse($e->isHealthy(), 'سلامت قبل از تنظیم کلید باید false');
        $t->expectException(EncryptionException::class, static function () use ($e): void {
            $e->encrypt('بدون کلید');
        }, 'encrypt بدون کلید باید استثنا بدهد');
        $e->useKeyHex(str_repeat('ab', 32));
        $t->assertTrue($e->isHealthy(), 'سلامت پس از تنظیم کلید باید true');
        $e->shutdown();
    });

    $t->run('Encryption هر بار iv(12)+tag(16) + ciphertext طول plaintext', function () use ($t, $mkEngine): void {
        $e = $mkEngine();
        foreach (['', 'a', 'hello', str_repeat('z', 100)] as $plain) {
            $raw = base64_decode($e->encrypt($plain), true);
            // iv(12) + tag(16) + cipher(==len plaintext)
            $t->assertSame(12 + 16 + strlen($plain), strlen($raw), 'ساختار iv+tag+cipher باید دقیق');
        }
    });

    $t->run('Encryption HKDF قطعی از طریق keyId + حساس به کلید', function () use ($t): void {
        $h = new HashingEngine();
        $a = new EncryptionEngine($h);
        $a->useKeyHex(str_repeat('ab', 32));
        $b = new EncryptionEngine($h);
        $b->useKeyHex(str_repeat('ab', 32));
        $c = new EncryptionEngine($h);
        $c->useKeyHex(str_repeat('cd', 32));
        $t->assertSame($a->keyId(), $b->keyId(), 'keyId قطعی است (HKDF یکسان → شناسه یکسان)');
        $t->assertFalse($a->keyId() === $c->keyId(), 'keyId به کلید حساس است');
        $t->assertSame(8, strlen($a->keyId()), 'keyId باید ۸ هگز نویسه باشد');
        // قبل از تنظیم کلید، keyId خالی
        $empty = new EncryptionEngine($h);
        $t->assertSame('', $empty->keyId(), 'keyId قبل از تنظیم کلید خالی');
    });

    $t->run('EncryptionEngine مانیفست + وابستگی engine.hashing', function () use ($t): void {
        $h = new HashingEngine();
        $e = EncryptionEngineFactory::create($h);
        $m = $e->manifest();
        $t->assertSame('engine.encryption', $m->id);
        $t->assertSame('0.1.0', $m->version);
        $t->assertSame('security', $m->group);
        $t->assertSame(300, $m->phase);
        $t->assertSame(['engine.hashing'], $m->dependsOn, 'Encryption به Hashing وابسته است (HKDF)');
    });
};
