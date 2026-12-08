<?php

declare(strict_types=1);

use Tavaan\Engines\Hashing\HashingEngine;
use Tavaan\Engines\Hashing\HashingEngineFactory;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور Hashing (موتور ۲۲).
 *
 * پوشش: sha256 بردار شناخته‌شده، HMAC بردار RFC 4231، safeCompare زمان-ثابت
 * (مسیر برابری/نابرابری/طول‌نامساوی)، hkdf قطعیت + حساسیت به info + طول.
 */

return static function (TestRunner $t): void {
    $t->run('Hashing sha256 بردار خالی شناخته‌شده است', function () use ($t): void {
        $h = new HashingEngine();
        // بردار رسمی NIST: sha256("") = e3b0c44...
        $t->assertSame(
            'e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855',
            $h->sha256(''),
            'sha256(empty) باید بردار رسمی NIST باشد',
        );
        // طول هگز همیشه ۶۴
        $t->assertSame(64, strlen($h->sha256('tavaan')));
    });

    $t->run('Hashing hmac بردار RFC 4231 Test Case 2', function () use ($t): void {
        $h = new HashingEngine();
        // RFC 4231 TC2: key="Jefe", data="what do ya want for nothing?"
        $mac = $h->hmac('what do ya want for nothing?', 'Jefe');
        $t->assertSame(
            '5bdcc146bf60754e6a042426089575c75a003f089d2739839dec58b964ec3843',
            $mac,
            'HMAC-SHA256 باید بردار RFC 4231 TC2 باشد',
        );
    });

    $t->run('Hashing hmacSha1 بردار RFC 2202 Test Case 2 — الگوریتم امضای سامان', function () use ($t): void {
        $h = new HashingEngine();
        // RFC 2202 TC2 (HMAC-SHA1): key="Jefe", data="what do ya want for nothing?"
        // بردار رسمی: effcdf6ae5eb2fa2d27416d5f184df9c259a7c79
        $mac = $h->hmacSha1('what do ya want for nothing?', 'Jefe');
        $t->assertSame(
            'effcdf6ae5eb2fa2d27416d5f184df9c259a7c79',
            $mac,
            'HMAC-SHA1 باید بردار RFC 2202 TC2 باشد',
        );
        // طول هگز همیشه ۴۰ (SHA-1 = ۲۰ بایت).
        $t->assertSame(40, strlen($h->hmacSha1('tavaan-saman-callback', 'secret')));
        // تمایز الگوریتم: HMAC-SHA1 ≠ HMAC-SHA256 برای همان ورودی.
        $t->assertFalse($h->hmacSha1('data', 'key') === $h->hmac('data', 'key'));
    });

    $t->run('Hashing safeCompare زمان-ثابت: برابری/نابرابری/طول‌نامساوی', function () use ($t): void {
        $h = new HashingEngine();
        $a = $h->hmac('data', 'key');
        $t->assertTrue($h->safeCompare($a, $a), 'مقایسهٔ هم‌نمونه باید true');
        $b = $h->hmac('data', 'key2');
        $t->assertFalse($h->safeCompare($a, $b), 'مقایسهٔ متفاوت باید false');
        // مسیر طول‌نامساوی: hash_equals قبل از مقایسه طول را چک می‌کند (false، بدون نشت).
        $t->assertFalse($h->safeCompare($a, 'short'), 'طول‌نامساوی باید false بدون استثنا');
        $t->assertFalse($h->safeCompare('short', $a), 'طول‌نامساوی معکوس نیز false');
    });

    $t->run('Hashing hkdf قطعیت + حساسیت به info + طول', function () use ($t): void {
        $h = new HashingEngine();
        $ikm = hex2bin('0b0b0b0b0b0b0b0b0b0b0b0b0b0b0b0b0b0b0b0b0b0b0b');
        $out1 = $h->hkdf($ikm, 32, 'ctx-a');
        $out2 = $h->hkdf($ikm, 32, 'ctx-a');
        $out3 = $h->hkdf($ikm, 32, 'ctx-b');
        $t->assertSame($out1, $out2, 'HKDF قطعی است (همان ikm+info → همان خروجی)');
        $t->assertFalse($out1 === $out3, 'HKDF به info حساس است (info متفاوت → خروجی متفاوت)');
        $t->assertSame(32, strlen($out1), 'HKDF با length=32 باید ۳۲ بایت برگرداند');
        // طول دلخواه
        $t->assertSame(16, strlen($h->hkdf($ikm, 16, 'ctx-a')), 'length=16 → ۱۶ بایت');
    });

    $t->run('HashingEngine مانیفست شناسه‌های کاتالوگ را حفظ می‌کند', function () use ($t): void {
        $h = HashingEngineFactory::create();
        $m = $h->manifest();
        $t->assertSame('engine.hashing', $m->id);
        $t->assertSame('0.1.0', $m->version);
        $t->assertSame('security', $m->group);
        $t->assertSame(310, $m->phase);
        $t->assertSame([], $m->dependsOn, 'Hashing وابستگی ندارد (لایهٔ پایه)');
    });
};
