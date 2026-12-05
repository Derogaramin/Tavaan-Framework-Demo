<?php

declare(strict_types=1);

use Tavaan\Engines\PersianAddress\PersianAddressEngine;
use Tavaan\Engines\PersianDate\PersianDateEngine;
use Tavaan\Engines\PersianNumber\PersianNumberEngine;
use Tavaan\Engines\PersianPayment\PersianPaymentEngine;
use Tavaan\Engines\PersianPost\PersianPostEngine;
use Tavaan\Engines\PersianSms\PersianSmsEngine;
use Tavaan\Engines\PersianString\PersianStringEngine;
use Tavaan\Engines\PersianValidation\PersianValidationEngine;
use Tavaan\Kernel\Boot;
use Tavaan\Tests\TestRunner;

/**
 * تست گام ۹ — Persian-First.
 * DoD: تقویم جلالی دقیق، اعتبارسنجی بومی (کدملی/شبا/موبایل)، درایورهای ایرانی.
 */

return static function (TestRunner $t): void {
    // ۱) تقویم جلالی: تبدیل دقیق + کبیسه
    $t->run('تقویم جلالی تبدیل دوطرفه و کبیسه را دقیق رعایت می‌کند', function () use ($t): void {
        $d = new PersianDateEngine();
        $t->assertSame([1404, 1, 1], $d->gregorianToJalali(2025, 3, 21), 'نوروز ۱۴۰۴ = ۲۰۲۵/۳/۲۱');
        $t->assertSame([1403, 1, 1], $d->gregorianToJalali(2024, 3, 20), 'نوروز ۱۴۰۳ (کبیسه) = ۲۰۲۴/۳/۲۰');
        $t->assertSame([2025, 3, 21], $d->jalaliToGregorian(1404, 1, 1), 'معکوس نوروز ۱۴۰۴');
        $t->assertTrue($d->isLeap(1403), '۱۴۰۳ باید کبیسه باشد');
        $t->assertFalse($d->isLeap(1404), '۱۴۰۴ نباید کبیسه باشد');
        $t->assertSame('1404/01/01', $d->format(1404, 1, 1));
        $today = $d->today();
        $t->assertTrue($today[0] >= 1400 && $today[0] <= 1420, 'امروز باید در بازهٔ معقول باشد');
    });

    // ۲) اعداد فارسی
    $t->run('موتور اعداد فارسی تبدیل ارقام و قالب货币 را رعایت می‌کند', function () use ($t): void {
        $n = new PersianNumberEngine();
        $t->assertSame('۱۲۳', $n->toPersian('123'));
        $t->assertSame('123', $n->toEnglish('۱۲۳'));
        $cur = $n->currency(1234567);
        $t->assertTrue(str_contains($cur, 'تومان'), 'قالب باید یکا داشته باشد');
        $t->assertTrue(str_contains($cur, '۱'), 'ارقام باید فارسی باشند');
    });

    // ۳) رشتهٔ فارسی
    $t->run('موتور رشتهٔ فارسی آشکارسازی، جهت و نرمال‌سازی را رعایت می‌کند', function () use ($t): void {
        $s = new PersianStringEngine();
        $t->assertTrue($s->isPersian('سلام دنیا'));
        $t->assertFalse($s->isPersian('hello world'));
        $t->assertSame('rtl', $s->direction('سلام'));
        $t->assertSame('ltr', $s->direction('hello'));
        $t->assertSame('سلام دنیا', $s->normalize('  سلام   دنیا  '));
    });

    // ۴) اعتبارسنجی بومی: کدملی، شبا، موبایل، کدپستی
    $t->run('اعتبارسنجی بومی کدملی/شبا/موبایل/کدپستی را درست تشخیص می‌دهد', function () use ($t): void {
        $v = new PersianValidationEngine();
        // کدملی: ساخت یک کد معتبر از پایهٔ ۹رقمی
        $base = '123456789';
        $sum = 0;
        for ($i = 0; $i < 9; $i++) {
            $sum += (int) $base[$i] * (10 - $i);
        }
        $rem = $sum % 11;
        $check = ($rem < 2) ? $rem : 11 - $rem;
        $validNational = $base . $check;
        $t->assertTrue($v->nationalId($validNational), 'کدملی معتبر باید پذیرفته شود');
        $t->assertFalse($v->nationalId('12345'), 'کدملی کوتاه باید رد شود');
        $t->assertFalse($v->nationalId('1111111111'), 'کدملی همه‌یکسان باید رد شود');
        // شبا: ساخت IBAN معتبر با محاسبهٔ رقم کنترل mod 97
        $bban = '0123456789012345678901';
        $probe = $bban . '1827' . '00';
        $r = 0;
        for ($i = 0, $len = strlen($probe); $i < $len; $i++) {
            $r = ($r * 10 + (int) $probe[$i]) % 97;
        }
        $c = (98 - $r) % 97;
        $validIban = 'IR' . str_pad((string) $c, 2, '0', STR_PAD_LEFT) . $bban;
        $t->assertTrue($v->iban($validIban), 'شبای معتبر باید پذیرفته شود');
        $t->assertFalse($v->iban('IR123'), 'شبای کوتاه باید رد شود');
        // موبایل
        $t->assertTrue($v->mobile('09123456789'));
        $t->assertTrue($v->mobile('+989123456789'));
        $t->assertFalse($v->mobile('12345'));
        // کدپستی
        $t->assertTrue($v->postalCode('1234567890'));
        $t->assertFalse($v->postalCode('12345'));
        $t->assertFalse($v->postalCode('1111111111'));
        $t->assertFalse($v->postalCode('0123456789'));
    });

    // ۵) پرداخت فارسی با ≥۲ درایور
    $t->run('موتور پرداخت فارسی با درایورهای زرین‌پال/سامان درخواست و تأیید می‌کند', function () use ($t): void {
        $p = new PersianPaymentEngine();
        $t->assertSame(2, $p->driverCount(), 'باید ≥۲ درایور داشته باشد');
        $res = $p->request(100000, 'https://app/cb', 'zarinpal');
        $t->assertTrue(isset($res['transaction_id']) && isset($res['redirect_url']));
        $t->assertTrue($p->verify($res['transaction_id'], 'zarinpal'));
        $res2 = $p->request(100000, 'https://app/cb', 'saman');
        $t->assertTrue(str_starts_with($res2['transaction_id'], 'sm-'));
        $t->assertTrue($p->verify($res2['transaction_id'], 'saman'));
    });

    // ۶) پیامک فارسی با ≥۲ درایور
    $t->run('موتور پیامک فارسی با درایورهای کاوه‌نگار/فراپیامک ارسال و موجودی دارد', function () use ($t): void {
        $sms = new PersianSmsEngine();
        $t->assertSame(2, $sms->driverCount());
        $t->assertTrue($sms->send('09123456789', 'کد تأیید: ۱۲۳۴۵۶'));
        $t->assertTrue($sms->balance('kavenegar') >= 0);
    });

    // ۷) پست فارسی
    $t->run('موتور پست فارسی رهگیری را برمی‌گرداند', function () use ($t): void {
        $post = new PersianPostEngine();
        $t->assertSame(1, $post->driverCount());
        $info = $post->track('123456789');
        $t->assertTrue(isset($info['status']) && isset($info['delivered']));
    });

    // ۸) آدرس فارسی
    $t->run('موتور آدرس فارسی قالب‌بندی و اعتبارسنجی کدپستی دارد', function () use ($t): void {
        $a = new PersianAddressEngine(new PersianValidationEngine());
        $t->assertSame('تهران، تهران، ولیعصر، ۱۲۳۴۵۶۷۸۹۰', $a->format([
            'province' => 'تهران', 'city' => 'تهران', 'street' => 'ولیعصر', 'postal' => '۱۲۳۴۵۶۷۸۹۰',
        ]));
        $t->assertTrue($a->validatePostal('1234567890'));
        $t->assertFalse($a->validatePostal('12345'));
    });

    // ۹) بوت یکپارچهٔ پشته با موتورهای فارسی
    $t->run('بوت یکپارچهٔ پشته با موتورهای فارسی‌محور سبز است', function () use ($t): void {
        $stack = tavaanTestStack();
        $boot = new Boot($stack);
        $boot->boot();
        $t->assertTrue($boot->isHealthy(), 'پشتهٔ ' . count($stack) . ' موتوری باید سالم باشد');
        $boot->shutdown();
    });
};
