<?php

declare(strict_types=1);

use Tavaan\Engines\CacheEngine;
use Tavaan\Engines\HttpClient\HttpTransport;
use Tavaan\Engines\PersianSms\Exceptions\PersianSmsEngineException;
use Tavaan\Engines\PersianSms\PersianSmsEngine;
use Tavaan\Engines\PersianSms\PersianSmsEngineFactory;
use Tavaan\Engines\PersianSms\SmsMessage;
use Tavaan\Engines\PersianValidation\PersianValidationEngine;
use Tavaan\Engines\RateLimit\RateLimitEngine;
use Tavaan\Engines\Str\StringEngine;
use Tavaan\Exception\Access\RateLimit;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    // mock HttpTransport: /verify/lookup.json و /sms/send.json همگی messageId برمی‌گردانند.
    $mockHttp = new class implements HttpTransport {
        public function request(string $method, string $url, ?string $body = null, array $headers = [], ?int $timeout = null): array
        {
            return $this->ok();
        }

        public function get(string $url, array $headers = []): array
        {
            return $this->ok();
        }

        public function post(string $url, string $body, array $headers = []): array
        {
            return $this->ok();
        }

        public function postJson(string $url, array $data, array $headers = []): array
        {
            return $this->ok();
        }

        private function ok(): array
        {
            return ['status' => 200, 'body' => json_encode(['entries' => [['messageid' => 'msg-123', 'cost' => 500]]], JSON_UNESCAPED_UNICODE) ?: '{}', 'headers' => []];
        }
    };

    $freshRateLimit = static fn () => new RateLimitEngine(new CacheEngine());
    // M-PersianSms-phantom (دور ۲): PersianValidationEngine تزریق می‌شود (نه new per-call).
    $validation = new PersianValidationEngine(new StringEngine());

    $makeEngine = static function () use ($mockHttp, $freshRateLimit, $validation): PersianSmsEngine {
        return new PersianSmsEngine(
            $mockHttp,
            $freshRateLimit(),
            $validation,
            [
                'kavenegar' => ['name' => 'kavenegar', 'api_key' => 'test-key', 'line_number' => '3000', 'sender' => '3000'],
                'farapayamak' => ['name' => 'farapayamak', 'api_key' => 'test-key', 'line_number' => '3000', 'sender' => '3000', 'password' => 'test-pass'],
            ],
        );
    };

    $t->run('PersianSms مانیفست + dependsOn + ۲ درایور', function () use ($t, $makeEngine): void {
        $e = $makeEngine();
        $m = $e->manifest();
        $t->assertSame('engine.persian-sms', $m->id);
        $t->assertSame(['engine.http-client', 'engine.rate-limit', 'engine.persian-validation'], $m->dependsOn);
        $t->assertSame(2, $e->driverCount());
    });

    $t->run('PersianSms rate limit — تلاش چهارم به گیرنده رد (S4 HIGH)', function () use ($t, $mockHttp, $freshRateLimit, $validation): void {
        $e = new PersianSmsEngine($mockHttp, $freshRateLimit(), $validation, [
            'kavenegar' => ['name' => 'kavenegar', 'api_key' => 'test-key', 'line_number' => '3000', 'sender' => '3000'],
        ]);
        $to = '09123456789';
        // ۳ ارسال موفق.
        for ($i = 0; $i < 3; $i++) {
            $r = $e->send($to, 'کد تأیید: ۱۲۳۴۵۶');
            $t->assertTrue($r->isSent(), 'ارسال ' . ($i + 1) . ' باید موفق باشد');
        }
        // تلاش چهارم → RateLimit.
        $t->expectException(RateLimit::class, static function () use ($e, $to): void {
            $e->send($to, 'باز-muted');
        });
    });

    $t->run('PersianSms SmsMessage UCS-2 — پیام فارسی ۷۵ نویسه → segments===2', function () use ($t): void {
        $body = str_repeat('ا', 75); // ۷۵ نویسهٔ فارسی → UCS-2، ۷۰/بخش → ۲ بخش.
        $msg = new SmsMessage('09123456789', $body);
        $t->assertSame('ucs-2', $msg->encoding);
        $t->assertSame(2, $msg->segments);
        $gsm = new SmsMessage('09123456789', str_repeat('a', 160));
        $t->assertSame('gsm-7', $gsm->encoding);
        $t->assertSame(1, $gsm->segments);
    });

    $t->run('PersianSms verifyCode OTP — messageId برمی‌گردد (mock)', function () use ($t, $makeEngine): void {
        $e = $makeEngine();
        $r = $e->verifyCode('09123456789', 't1', ['token' => '123456']);
        $t->assertTrue($r->isSent());
        $t->assertTrue($r->messageId !== null);
    });

    $t->run('PersianSms گیرنده نامعتبر رد — پیش از ارسال', function () use ($t, $makeEngine): void {
        $e = $makeEngine();
        $t->expectException(PersianSmsEngineException::class, static function () use ($e): void {
            $e->send('123', 'hello');
        });
    });

    $t->run('PersianSms PersianValidationEngine تزریق‌شده (نه new per-call) + Farapayamak password field', function () use ($t): void {
        $src = (string) file_get_contents(__DIR__ . '/../src/PersianSmsEngine.php');
        $t->assertFalse(str_contains($src, 'new PersianValidationEngine('), 'هیچ new per-call PersianValidationEngine');
        $cfgSrc = (string) file_get_contents(__DIR__ . '/../src/ProviderConfig.php');
        $t->assertTrue(str_contains($cfgSrc, 'public ?string $password = null'), 'فیلد password اختصاصی موجود');
        $drvSrc = (string) file_get_contents(__DIR__ . '/../src/FarapayamakDriver.php');
        $t->assertTrue(str_contains($drvSrc, 'farapayamakPassword'), 'فراپیامک از فیلد password استفاده می‌کند');
    });

    $t->run('PersianSms no hardcoded apiKey در موتور', function () use ($t): void {
        $src = (string) file_get_contents(__DIR__ . '/../src/PersianSmsEngine.php');
        $t->assertFalse(str_contains($src, "'API_KEY"), 'هیچ apiKey پیش‌فرضی');
    });

    $t->run('PersianSms factory create(...) نمونهٔ کارا', function () use ($t, $mockHttp, $freshRateLimit, $validation): void {
        $e = PersianSmsEngineFactory::create($mockHttp, $freshRateLimit(), $validation, []);
        $t->assertTrue($e instanceof PersianSmsEngine);
    });
};
