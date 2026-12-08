<?php

declare(strict_types=1);

use Tavaan\Engines\Clock\ClockEngine;
use Tavaan\Engines\Hashing\HashingEngine;
use Tavaan\Engines\HttpClient\HttpTransport;
use Tavaan\Engines\PersianPayment\Exceptions\PersianPaymentEngineException;
use Tavaan\Engines\PersianPayment\PersianPaymentEngine;
use Tavaan\Engines\PersianPayment\PersianPaymentEngineFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    // mock HttpTransport: Zarinpal Request → Authority؛ Verify → code=100 + مبلغ منطبق.
    // Saman: Init postJson مبلغ را captured می‌کند؛ VerifyTransaction (post با RefNum)
    // پاسخ با مبلغ top-level برمی‌گرداند. $samanVerifyBody برای آزمون‌های fail-closed.
    $mockHttp = new class implements HttpTransport {
        public string $samanVerifyBody = '';
        private int $samanAmount = 0;

        public function request(string $method, string $url, ?string $body = null, array $headers = [], ?int $timeout = null): array
        {
            return $this->respond($body);
        }

        public function get(string $url, array $headers = []): array
        {
            return ['status' => 200, 'body' => '{}', 'headers' => []];
        }

        public function post(string $url, string $body, array $headers = []): array
        {
            return $this->respond($body);
        }

        public function postJson(string $url, array $data, array $headers = []): array
        {
            // Saman Init: مبلغ را برای پاسخ Verify ذخیره می‌کند.
            if (isset($data['Amount'])) {
                $this->samanAmount = (int) $data['Amount'];
            }

            return $this->respond(json_encode($data, JSON_UNESCAPED_UNICODE) ?: '{}');
        }

        private function respond(?string $body): array
        {
            $b = (string) $body;
            // Zarinpal Request → Authority.
            if (str_contains($b, 'callback_url')) {
                return ['status' => 200, 'body' => json_encode(['data' => ['authority' => 'AUTHTEST123456', 'code' => 100]], JSON_UNESCAPED_UNICODE) ?: '{}', 'headers' => []];
            }
            // Saman Verify (form-encoded با RefNum) → پاسخ top-level amount/status.
            if (str_contains($b, 'RefNum')) {
                if ($this->samanVerifyBody !== '') {
                    return ['status' => 200, 'body' => $this->samanVerifyBody, 'headers' => []];
                }

                return ['status' => 200, 'body' => json_encode(['amount' => $this->samanAmount, 'status' => 'OK'], JSON_UNESCAPED_UNICODE) ?: '{}', 'headers' => []];
            }
            // Zarinpal Verify → code+ref_id+amount.
            $parsed = json_decode($b, true) ?: [];
            $amount = $parsed['amount'] ?? 0;

            return ['status' => 200, 'body' => json_encode(['data' => ['code' => 100, 'ref_id' => 'REF123', 'amount' => $amount]], JSON_UNESCAPED_UNICODE) ?: '{}', 'headers' => []];
        }
    };

    $makeEngine = static function () use ($mockHttp): PersianPaymentEngine {
        return new PersianPaymentEngine(
            $mockHttp,
            new ClockEngine(),
            new HashingEngine(),
            [
                'zarinpal' => ['name' => 'zarinpal', 'merchant_id' => 'test-merchant', 'secret' => 'test-secret', 'callback_url' => 'https://app.test/cb', 'sandbox' => true],
                'saman' => ['name' => 'saman', 'merchant_id' => 'test-merchant', 'secret' => 'test-secret', 'callback_url' => 'https://app.test/cb', 'sandbox' => true],
            ],
        );
    };

    $t->run('PersianPayment مانیفست + dependsOn + ۲ درایور', function () use ($t, $makeEngine): void {
        $e = $makeEngine();
        $m = $e->manifest();
        $t->assertSame('engine.persian-payment', $m->id);
        $t->assertSame(['engine.http-client', 'engine.clock', 'engine.hashing'], $m->dependsOn);
        $t->assertSame(2, $e->driverCount());
    });

    $t->run('PersianPayment callback جعلی (orderId ناموجود) رد می‌شود — رفع CRITICAL', function () use ($t, $makeEngine): void {
        $e = $makeEngine();
        $t->expectException(PersianPaymentEngineException::class, static function () use ($e): void {
            $e->verify('ord-nonexistent', 100000, ['Authority' => 'AUTHTEST123456']);
        }, 'تراکنش ذخیره‌شده یافت نشد');
    });

    $t->run('PersianPayment amount tamper — expected ≠ stored رد می‌شود — رفع CRITICAL', function () use ($t, $makeEngine): void {
        $e = $makeEngine();
        $res = $e->request(1000, 'https://app.test/cb', 'zarinpal');
        $orderId = $res['order_id'];
        $t->expectException(PersianPaymentEngineException::class, static function () use ($e, $orderId): void {
            $e->verify($orderId, 1000000, ['Authority' => 'AUTHTEST123456']);
        }, 'تفاوت مبلغ');
    });

    $t->run('PersianPayment callback allowlist — میزبان خارجی رد', function () use ($t, $makeEngine): void {
        $e = $makeEngine();
        $t->expectException(PersianPaymentEngineException::class, static function () use ($e): void {
            $e->request(1000, 'https://evil.example.com/cb', 'zarinpal');
        });
    });

    $t->run('PersianPayment verify معتبر (mock موفقیت + مبلغ منطبق) → PaymentReceipt paid', function () use ($t, $makeEngine): void {
        $e = $makeEngine();
        $amount = 100000;
        $res = $e->request($amount, 'https://app.test/cb', 'zarinpal');
        $receipt = $e->verify($res['order_id'], $amount, ['Authority' => 'AUTHTEST123456']);
        $t->assertTrue($receipt->isPaid(), 'رسید باید paid باشد');
        $t->assertSame($amount, $receipt->verifiedAmount, 'مبلغ منطبق');
        $t->assertTrue($receipt->refId !== null);
    });

    $t->run('PersianPayment Saman امضای نامعتبر callback رد می‌شود — رفع CRITICAL', function () use ($t, $makeEngine): void {
        $e = $makeEngine();
        $res = $e->request(100000, 'https://app.test/cb', 'saman');
        // امضای غلط در callback → safeCompare ناموفق → پرتاب.
        $t->expectException(PersianPaymentEngineException::class, static function () use ($e, $res): void {
            $e->verify($res['order_id'], 100000, ['Amount' => '100000', 'OrderId' => 'x', 'State' => 'OK', 'Signature' => 'deadbeef'], 'saman');
        });
    });

    // ==== C3: تست‌های رفع forgery سامان (دور ۲) ====

    $t->run('C3(a) Saman callback جعلی {State:OK} بدون Amount/Signature → MUST throw (C1+C2 بسته)', function () use ($t, $makeEngine): void {
        $e = $makeEngine();
        $res = $e->request(100000, 'https://app.test/cb', 'saman');
        // حمله: callback با State=OK ولی بدون Amount و Signature → C2 (هیچ bypass) رد.
        $t->expectException(PersianPaymentEngineException::class, static function () use ($e, $res): void {
            $e->verify($res['order_id'], 100000, ['State' => 'OK'], 'saman');
        }, 'امضای callback نامعتبر');
    });

    $t->run('C3(b) Saman پاسخ VerifyTransaction بدون فیلد amount (بدنهٔ غایب/خطا) → MUST throw (C1 بسته)', function () use ($t, $makeEngine, $mockHttp): void {
        $e = $makeEngine();
        $amount = 100000;
        $res = $e->request($amount, 'https://app.test/cb', 'saman');
        // امضای معتبر لازم تا به C1 برسیم.
        $hash = new HashingEngine();
        $canonical = $amount . ';order-cb;' . 'OK';
        $sig = $hash->hmacSha1($canonical, 'test-secret');
        // پاسخ دروازه بدون فیلد amount (خطا/مخدوش) → C1 fail-closed.
        $mockHttp->samanVerifyBody = json_encode(['status' => 'error', 'description' => 'invalid refnum'], JSON_UNESCAPED_UNICODE) ?: '{}';
        try {
            $t->expectException(PersianPaymentEngineException::class, static function () use ($e, $res, $amount, $sig): void {
                $e->verify($res['order_id'], $amount, ['Amount' => (string) $amount, 'OrderId' => 'order-cb', 'State' => 'OK', 'Signature' => $sig], 'saman');
            }, 'بدون مبلغ');
        } finally {
            $mockHttp->samanVerifyBody = '';
        }
    });

    $t->run('C3(b-alt) Saman بدنهٔ غیر-JSON (مخدوش) → MUST throw (C1 fail-closed)', function () use ($t, $makeEngine, $mockHttp): void {
        $e = $makeEngine();
        $amount = 50000;
        $res = $e->request($amount, 'https://app.test/cb', 'saman');
        $hash = new HashingEngine();
        $sig = $hash->hmacSha1($amount . ';order-malformed;OK', 'test-secret');
        $mockHttp->samanVerifyBody = '<<<not-json-malformed-body<<<';
        try {
            $t->expectException(PersianPaymentEngineException::class, static function () use ($e, $res, $amount, $sig): void {
                $e->verify($res['order_id'], $amount, ['Amount' => (string) $amount, 'OrderId' => 'order-malformed', 'State' => 'OK', 'Signature' => $sig], 'saman');
            }, 'بدون مبلغ');
        } finally {
            $mockHttp->samanVerifyBody = '';
        }
    });

    $t->run('C3(c) Saman verify مثبت — HMAC-SHA1 معتبر + مبلغ منطبق + state موفق → PAID', function () use ($t, $makeEngine): void {
        $e = $makeEngine();
        $amount = 100000;
        $res = $e->request($amount, 'https://app.test/cb', 'saman');
        $hash = new HashingEngine();
        $orderIdCb = 'order-pos-1';
        $canonical = $amount . ';' . $orderIdCb . ';' . 'OK';
        $sig = $hash->hmacSha1($canonical, 'test-secret');
        $receipt = $e->verify($res['order_id'], $amount, ['Amount' => (string) $amount, 'OrderId' => $orderIdCb, 'State' => 'OK', 'Signature' => $sig], 'saman');
        $t->assertTrue($receipt->isPaid(), 'رسید سامان باید paid باشد');
        $t->assertSame($amount, $receipt->verifiedAmount, 'مبلغ سامان منطبق');
        $t->assertTrue($receipt->refId !== null, 'refId سامان موجود');
    });

    $t->run('C3 Saman state ناموفق (حتی با امضای معتبر) → MUST throw (gate پیش از مبلغ)', function () use ($t, $makeEngine): void {
        $e = $makeEngine();
        $amount = 100000;
        $res = $e->request($amount, 'https://app.test/cb', 'saman');
        $hash = new HashingEngine();
        // امضای معتبر ولی state = Failed (ناموفق) → گیت state رد.
        $sig = $hash->hmacSha1($amount . ';order-fail;Failed', 'test-secret');
        $t->expectException(PersianPaymentEngineException::class, static function () use ($e, $res, $amount, $sig): void {
            $e->verify($res['order_id'], $amount, ['Amount' => (string) $amount, 'OrderId' => 'order-fail', 'State' => 'Failed', 'Signature' => $sig], 'saman');
        }, 'وضعیت callback ناموفق');
    });

    $t->run('PersianPayment no str_starts_with trust + no hardcoded merchant در موتور', function () use ($t): void {
        $src = (string) file_get_contents(__DIR__ . '/../src/PersianPaymentEngine.php');
        $t->assertFalse(str_contains($src, 'str_starts_with'), 'verify دیگر از پیشوند-اعتماد استفاده نمی‌کند');
        $t->assertFalse(str_contains($src, "'MERCHANT"), 'هیچ merchant پیش‌فرضی');
    });

    $t->run('SamanDriver URL صحیح shaparak است (نه shapal) + HMAC-SHA1 + no fallback/bypass', function () use ($t): void {
        $src = (string) file_get_contents(__DIR__ . '/../src/SamanDriver.php');
        $t->assertTrue(str_contains($src, 'sep.shaparak.ir'), 'میزبان شاپرک صحیح');
        $t->assertFalse(str_contains($src, 'shapal'), 'shapal حذف شده');
        $t->assertTrue(str_contains($src, 'hmacSha1'), 'HMAC-SHA1 به‌کار برده');
        $t->assertFalse(str_contains($src, '?? $expectedAmountRials'), 'هیچ fallback مبلغ به expected');
        $t->assertFalse(str_contains($src, "return \$state === 'OK'"), 'هیچ bypass امضا روی فیلد خالی');
    });

    $t->run('PersianPayment factory create(...) نمونهٔ کارا', function () use ($t, $mockHttp): void {
        $e = PersianPaymentEngineFactory::create(
            $mockHttp,
            new ClockEngine(),
            new HashingEngine(),
            [],
        );
        $t->assertTrue($e instanceof PersianPaymentEngine);
    });
};
