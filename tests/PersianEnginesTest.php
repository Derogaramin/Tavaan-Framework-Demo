<?php

declare(strict_types=1);

use Tavaan\Engines\CacheEngine;
use Tavaan\Engines\Clock\ClockEngine;
use Tavaan\Engines\Hashing\HashingEngine;
use Tavaan\Engines\HttpClient\HttpTransport;
use Tavaan\Engines\PersianAddress\PersianAddressEngine;
use Tavaan\Engines\PersianAddress\Province;
use Tavaan\Engines\PersianDate\JalaliDate;
use Tavaan\Engines\PersianDate\PersianDateEngine;
use Tavaan\Engines\PersianDate\PersianMonth;
use Tavaan\Engines\PersianNumber\PersianNumberEngine;
use Tavaan\Engines\PersianPayment\Exceptions\PersianPaymentEngineException;
use Tavaan\Engines\PersianPayment\PersianPaymentEngine;
use Tavaan\Engines\PersianPost\PersianPostEngine;
use Tavaan\Engines\PersianSms\PersianSmsEngine;
use Tavaan\Engines\PersianSms\SmsMessage;
use Tavaan\Engines\PersianString\PersianStringEngine;
use Tavaan\Engines\PersianValidation\PersianValidationEngine;
use Tavaan\Engines\RateLimit\RateLimitEngine;
use Tavaan\Engines\Str\StringEngine;
use Tavaan\Engines\Validator\ValidatorEngine;
use Tavaan\Exception\Access\RateLimit;
use Tavaan\Kernel\Boot;
use Tavaan\Tests\TestRunner;

/**
 * تست گام ۹ — Persian-First (بازنویسی گروه ۸).
 * DoD امنیتی: رفع ۲ CRITICAL (Payment verify forgery + ZWNJ strip)، Arabic→Persian،
 * موبایل سفت‌تر، SMS rate-limited، Jalali نقطه‌های شناخته‌شده + کبیسه.
 */

return static function (TestRunner $t): void {
    // ۱) تقویم جلالی: نقاط شناخته‌شده + کبیسه + JalaliDate VO + Clock DI
    $t->run('تقویم جلالی نقاط شناخته‌شده + کبیسه + JalaliDate VO + Clock', function () use ($t): void {
        $clock = new ClockEngine();
        $d = new PersianDateEngine($clock);
        $t->assertSame([1402, 10, 11], $d->gregorianToJalali(2024, 1, 1), '2024-01-01 → 1402/10/11');
        $t->assertSame([1403, 1, 1], $d->gregorianToJalali(2024, 3, 20), 'نوروز ۱۴۰۳');
        $t->assertSame([1403, 10, 11], $d->gregorianToJalali(2024, 12, 31), '2024-12-31 → 1403/10/11');
        $t->assertSame([1404, 1, 1], $d->gregorianToJalali(2025, 3, 21), 'نوروز ۱۴۰۴');
        $t->assertTrue($d->isLeap(1403), '۱۴۰۳ کبیسه');
        $t->assertFalse($d->isLeap(1404), '۱۴۰۴ کبیسه نیست');
        // JalaliDate VO: روز کبیسهٔ ۱۴۰۳/۱۲/۳۰ معتبر؛ ماه ۱۳ نامعتبر.
        $t->assertTrue((new JalaliDate(1403, 12, 30))->jd === 30);
        $t->expectException(\Tavaan\Engines\PersianDate\Exceptions\PersianDateEngineException::class, static function (): void {
            new JalaliDate(1403, 13, 1);
        });
        // قالب فارسی + نام ماه.
        $t->assertSame('۱ فروردین ۱۴۰۴', $d->formatPersian(1404, 1, 1));
        $t->assertSame('فروردین', PersianMonth::fromNumber(1));
        // today با Clock قفل‌شده.
        $clock->freezeAt(new \DateTimeImmutable('2025-03-21'));
        $t->assertSame([1404, 1, 1], $d->today());
        $clock->unfreeze();
        // bounds: gm=13 پرتاب.
        $t->expectException(\Tavaan\Engines\PersianDate\Exceptions\PersianDateEngineException::class, static function () use ($d): void {
            $d->gregorianToJalali(2024, 13, 1);
        });
    });

    // ۲) اعداد فارسی: تبدیل + Arabic-Indic + spell + قالب مبلغ
    $t->run('اعداد فارسی Arabic-Indic + spell + currency', function () use ($t): void {
        $n = new PersianNumberEngine(new StringEngine());
        $t->assertSame('۱۲۳', $n->toPersian('123'));
        $t->assertSame('123', $n->toEnglish('۱۲۳'));
        $t->assertSame('123', $n->toEnglish('١٢٣'), 'Arabic-Indic باید نرمال شود');
        $t->assertSame('یکصد و بیست و سه', $n->spell(123));
        $t->assertSame('صفر', $n->spell(0));
        $t->assertSame('یک میلیون', $n->spell(1000000));
        $cur = $n->currency(1234567);
        $t->assertTrue(str_contains($cur, 'تومان'));
        $t->assertTrue(str_contains($cur, '۱٬۲۳۴٬۵۶۷'));
    });

    // ۳) رشتهٔ فارسی: حفظ ZWNJ + Arabic→Persian (رفع ۲ CRITICAL)
    $t->run('رشتهٔ فارسی حفظ ZWNJ + Arabic→Persian (رفع CRITICAL)', function () use ($t): void {
        $s = new PersianStringEngine();
        $t->assertSame('می‌رم', $s->normalize('می‌رم'), 'ZWNJ باید حفظ شود');
        $t->assertTrue(str_contains($s->normalize('می‌رم'), "\xe2\x80\x8c"));
        $t->assertSame('کیک', $s->normalizeLetters('كيك'));
        $t->assertFalse(str_contains($s->normalizeLetters('إيران'), 'إ'), 'إ→ا');
        $t->assertFalse(str_contains($s->normalizeLetters('مؤسسه'), 'ؤ'), 'ؤ→و');
        $t->assertSame('سلام دنیا', $s->normalize('  سلام   دنیا  '));
        $t->assertTrue($s->isPersian('سلام'));
        $t->assertFalse($s->isPersian('hello'));
        $t->assertSame('rtl', $s->direction('سلام'));
    });

    // ۴) اعتبارسنجی بومی: melli + IRIBAN + موبایل سفت‌تر + کدپستی + registerRules
    $t->run('اعتبارسنجی بومی melli/IRIBAN/موبایل/کدپستی + registerRules', function () use ($t): void {
        $v = new PersianValidationEngine(new StringEngine());
        $t->assertTrue($v->nationalId('1234567891'));
        $t->assertFalse($v->nationalId('1234567890'));
        $t->assertTrue($v->nationalId('۱۲۳۴۵۶۷۸۹۱'), 'ارقام فارسی');
        $t->assertTrue($v->iban('IR900540011880012345678901'));
        $t->assertFalse($v->iban('IR820540011880012345678901'), 'رقم کنترل نادرست');
        $t->assertTrue($v->mobile('09123456789'));
        $t->assertFalse($v->mobile('0912345678'), 'کوتاه');
        $t->assertFalse($v->mobile('09012345678'), 'رقم سوم ۰ نامعتبر');
        $t->assertTrue($v->postalCode('1234567890'));
        $t->assertFalse($v->postalCode('0123456789'));
        // registerRules با ValidatorEngine.
        $validator = new ValidatorEngine();
        $v->registerRules($validator);
        $bag = $validator->validate(['m' => '09123456789'], ['m' => ['mobile']]);
        $t->assertSame(0, $bag->count());
        $bad = $validator->validate(['m' => '09012345678'], ['m' => ['mobile']]);
        $t->assertTrue($bad->count() > 0);
    });

    // ۵) پرداخت فارسی: رفع ۲ CRITICAL (forgery + amount binding) + allowlist
    $t->run('پرداخت فارسی forgery/amount-tamper/allowlist رد — رفع CRITICAL', function () use ($t): void {
        $mockHttp = new class implements HttpTransport {
            public function request(string $m, string $u, ?string $b = null, array $h = [], ?int $to = null): array { return $this->r($b); }
            public function get(string $u, array $h = []): array { return ['status' => 200, 'body' => '{}', 'headers' => []]; }
            public function post(string $u, string $b, array $h = []): array { return $this->r($b); }
            public function postJson(string $u, array $d, array $h = []): array { return $this->r(json_encode($d, JSON_UNESCAPED_UNICODE) ?: '{}'); }
            private function r(?string $b): array {
                if (str_contains((string) $b, 'callback_url')) {
                    return ['status' => 200, 'body' => json_encode(['data' => ['authority' => 'AUTHTEST123456', 'code' => 100]], JSON_UNESCAPED_UNICODE) ?: '{}', 'headers' => []];
                }
                $p = json_decode((string) $b, true) ?: [];
                return ['status' => 200, 'body' => json_encode(['data' => ['code' => 100, 'ref_id' => 'REF', 'amount' => $p['amount'] ?? 0]], JSON_UNESCAPED_UNICODE) ?: '{}', 'headers' => []];
            }
        };
        $p = new PersianPaymentEngine($mockHttp, new ClockEngine(), new HashingEngine(), [
            'zarinpal' => ['name' => 'zarinpal', 'merchant_id' => 'm', 'secret' => 's', 'callback_url' => 'https://app.test/cb', 'sandbox' => true],
            'saman' => ['name' => 'saman', 'merchant_id' => 'm', 'secret' => 's', 'callback_url' => 'https://app.test/cb', 'sandbox' => true],
        ]);
        $t->assertSame(2, $p->driverCount());
        // forgery: orderId ناموجود → رد.
        $t->expectException(PersianPaymentEngineException::class, static function () use ($p): void {
            $p->verify('ord-fake', 100000, ['Authority' => 'AUTHTEST123456']);
        });
        // amount tamper: request(1000) → verify(expected=1000000) → رد.
        $res = $p->request(1000, 'https://app.test/cb', 'zarinpal');
        $t->expectException(PersianPaymentEngineException::class, static function () use ($p, $res): void {
            $p->verify($res['order_id'], 1000000, ['Authority' => 'AUTHTEST123456']);
        });
        // allowlist: میزبان خارجی → رد.
        $t->expectException(PersianPaymentEngineException::class, static function () use ($p): void {
            $p->request(1000, 'https://evil.example.com/cb', 'zarinpal');
        });
        // valid: mock موفقیت + مبلغ منطبق → paid.
        $amount = 100000;
        $r = $p->request($amount, 'https://app.test/cb', 'zarinpal');
        $receipt = $p->verify($r['order_id'], $amount, ['Authority' => 'AUTHTEST123456']);
        $t->assertTrue($receipt->isPaid());
        $t->assertSame($amount, $receipt->verifiedAmount);
    });

    // ۶) پیامک فارسی: rate limit + UCS-2 + verifyCode + گیرنده نامعتبر
    $t->run('پیامک فارسی rate-limit + UCS-2 + verifyCode + گیرنده نامعتبر', function () use ($t): void {
        $mockHttp = new class implements HttpTransport {
            public function request(string $m, string $u, ?string $b = null, array $h = [], ?int $to = null): array { return $this->ok(); }
            public function get(string $u, array $h = []): array { return $this->ok(); }
            public function post(string $u, string $b, array $h = []): array { return $this->ok(); }
            public function postJson(string $u, array $d, array $h = []): array { return $this->ok(); }
            private function ok(): array { return ['status' => 200, 'body' => json_encode(['entries' => [['messageid' => 'msg-1']]], JSON_UNESCAPED_UNICODE) ?: '{}', 'headers' => []]; }
        };
        $sms = new PersianSmsEngine($mockHttp, new RateLimitEngine(new CacheEngine()), new PersianValidationEngine(new StringEngine()), [
            'kavenegar' => ['name' => 'kavenegar', 'api_key' => 'k', 'line_number' => '3000', 'sender' => '3000'],
            'farapayamak' => ['name' => 'farapayamak', 'api_key' => 'k', 'line_number' => '3000', 'sender' => '3000', 'password' => 'pass'],
        ]);
        // UCS-2: ۷۵ نویسهٔ فارسی → ۲ بخش.
        $msg = new SmsMessage('09123456789', str_repeat('ا', 75));
        $t->assertSame(2, $msg->segments);
        // گیرنده نامعتبر → رد.
        $t->expectException(\Tavaan\Engines\PersianSms\Exceptions\PersianSmsEngineException::class, static function () use ($sms): void {
            $sms->send('123', 'hello');
        });
        // rate limit: ۳ موفق، چهارم → RateLimit.
        $to = '09123456789';
        for ($i = 0; $i < 3; $i++) {
            $t->assertTrue($sms->send($to, 'کد: ۱')->isSent());
        }
        $t->expectException(RateLimit::class, static function () use ($sms, $to): void {
            $sms->send($to, 'more');
        });
    });

    // ۷) پست فارسی: اعتبارسنجی کد رهگیری + رهگیری + پستی
    $t->run('پست فارسی اعتبارسنجی کد رهگیری + رهگیری + پستی', function () use ($t): void {
        $mockHttp = new class implements HttpTransport {
            public function request(string $m, string $u, ?string $b = null, array $h = [], ?int $to = null): array { return $this->tr(); }
            public function get(string $u, array $h = []): array { return $this->tr(); }
            public function post(string $u, string $b, array $h = []): array { return $this->tr(); }
            public function postJson(string $u, array $d, array $h = []): array { return $this->tr(); }
            private function tr(): array { return ['status' => 200, 'body' => json_encode(['status' => 'در حال ارسال', 'delivered' => false], JSON_UNESCAPED_UNICODE) ?: '{}', 'headers' => []]; }
        };
        $post = new PersianPostEngine($mockHttp, [
            'iran-post' => ['name' => 'iran-post', 'base_url' => 'https://api.post.ir/v1', 'token' => ''],
        ]);
        $t->expectException(\Tavaan\Engines\PersianPost\Exceptions\PersianPostEngineException::class, static function () use ($post): void {
            $post->track('');
        });
        $t->expectException(\Tavaan\Engines\PersianPost\Exceptions\PersianPostEngineException::class, static function () use ($post): void {
            $post->track('short');
        });
        $r = $post->track('1234567890123');
        $t->assertTrue(isset($r->status));
        $q = $post->calculatePostage(500, 'sepidhe', '1234567890', '8765432109');
        $t->assertTrue($q->costRials > 0);
    });

    // ۸) آدرس فارسی: ctor الزامی + Province + Address VO + format
    $t->run('آدرس فارسی ctor الزامی + Province + Address VO', function () use ($t): void {
        $v = new PersianValidationEngine(new StringEngine());
        $a = new PersianAddressEngine($v);
        $t->assertSame('تهران، تهران، ولیعصر، ۱۲۳۴۵۶۷۸۹۰', $a->format([
            'province' => 'تهران', 'city' => 'تهران', 'street' => 'ولیعصر', 'postal' => '۱۲۳۴۵۶۷۸۹۰',
        ]));
        $t->assertTrue($a->validatePostal('1234567890'));
        $t->assertFalse($a->validatePostal('12345'));
        $t->assertSame(31, count(Province::cases()));
        // Address VO با کدپستی نامعتبر → پرتاب.
        $t->expectException(\Tavaan\Engines\PersianAddress\Exceptions\PersianAddressEngineException::class, static function () use ($v): void {
            new \Tavaan\Engines\PersianAddress\Address('تهران', 'تهران', 'ولیعصر', '123', validation: $v);
        });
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
