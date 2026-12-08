<?php

declare(strict_types=1);

use Tavaan\Engines\Clock\ClockEngine;
use Tavaan\Engines\Hashing\HashingEngine;
use Tavaan\Engines\HttpClient\HttpTransport;
use Tavaan\Engines\PersianPayment\Exceptions\PersianPaymentEngineException;
use Tavaan\Engines\PersianPayment\PersianPaymentEngine;
use Tavaan\Engines\PersianPayment\PersianPaymentEngineFactory;
use Tavaan\Engines\Secret\SecretEngine;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    // mock HttpTransport: Request → Authority؛ Verify → code=100 + مبلغ منطبق.
    $mockHttp = new class implements HttpTransport {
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
            return $this->respond(json_encode($data, JSON_UNESCAPED_UNICODE) ?: '{}');
        }

        private function respond(?string $body): array
        {
            // مسیر Request.json → Authority؛ Verify.json → code+ref_id+amount.
            if (str_contains((string) $body, 'callback_url')) {
                return ['status' => 200, 'body' => json_encode(['data' => ['authority' => 'AUTHTEST123456', 'code' => 100]], JSON_UNESCAPED_UNICODE) ?: '{}', 'headers' => []];
            }
            $parsed = json_decode((string) $body, true) ?: [];
            $amount = $parsed['amount'] ?? 0;

            return ['status' => 200, 'body' => json_encode(['data' => ['code' => 100, 'ref_id' => 'REF123', 'amount' => $amount]], JSON_UNESCAPED_UNICODE) ?: '{}', 'headers' => []];
        }
    };

    $makeEngine = static function () use ($mockHttp): PersianPaymentEngine {
        return new PersianPaymentEngine(
            $mockHttp,
            new ClockEngine(),
            new HashingEngine(),
            new SecretEngine(),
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
        $t->assertSame(['engine.http-client', 'engine.clock', 'engine.hashing', 'engine.secret'], $m->dependsOn);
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
            $e->verify($res['order_id'], 100000, ['Amount' => '100000', 'OrderId' => 'x', 'State' => 'OK', 'Signature' => 'deadbeef']);
        });
    });

    $t->run('PersianPayment no str_starts_with trust + no hardcoded merchant در موتور', function () use ($t): void {
        $src = (string) file_get_contents(__DIR__ . '/../src/PersianPaymentEngine.php');
        $t->assertFalse(str_contains($src, 'str_starts_with'), 'verify دیگر از پیشوند-اعتماد استفاده نمی‌کند');
        $t->assertFalse(str_contains($src, "'MERCHANT"), 'هیچ merchant پیش‌فرضی');
    });

    $t->run('PersianPayment factory create(...) نمونهٔ کارا', function () use ($t, $mockHttp): void {
        $e = PersianPaymentEngineFactory::create(
            $mockHttp,
            new ClockEngine(),
            new HashingEngine(),
            new SecretEngine(),
            [],
        );
        $t->assertTrue($e instanceof PersianPaymentEngine);
    });
};
