<?php

declare(strict_types=1);

use Tavaan\Engines\HttpClient\HttpTransport;
use Tavaan\Engines\PersianPost\Exceptions\PersianPostEngineException;
use Tavaan\Engines\PersianPost\PersianPostEngine;
use Tavaan\Engines\PersianPost\PersianPostEngineFactory;
use Tavaan\Exception\Configuration\ConfigInvalid;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $mockHttp = new class implements HttpTransport {
        public function request(string $method, string $url, ?string $body = null, array $headers = [], ?int $timeout = null): array
        {
            return $this->track();
        }

        public function get(string $url, array $headers = []): array
        {
            return $this->track();
        }

        public function post(string $url, string $body, array $headers = []): array
        {
            return $this->track();
        }

        public function postJson(string $url, array $data, array $headers = []): array
        {
            return $this->track();
        }

        private function track(): array
        {
            return ['status' => 200, 'body' => json_encode(['status' => 'تحویل شد', 'delivered' => true, 'events' => [['at' => '2024-01-01', 'city' => 'تهران', 'description' => 'ثبت']]], JSON_UNESCAPED_UNICODE) ?: '{}', 'headers' => []];
        }
    };

    $makeEngine = static fn () => new PersianPostEngine($mockHttp, [
        'iran-post' => ['name' => 'iran-post', 'base_url' => 'https://api.post.ir/v1', 'token' => ''],
    ]);

    $t->run('PersianPost مانیفست + dependsOn + ۱ درایور', function () use ($t, $makeEngine): void {
        $e = $makeEngine();
        $m = $e->manifest();
        $t->assertSame('engine.persian-post', $m->id);
        $t->assertSame(['engine.http-client'], $m->dependsOn);
        $t->assertSame(1, $e->driverCount());
    });

    $t->run('PersianPost driverConfig غایب → ConfigInvalid (M-PersianPost-stub، fail-closed)', function () use ($t, $mockHttp): void {
        $t->expectException(ConfigInvalid::class, static function () use ($mockHttp): void {
            new PersianPostEngine($mockHttp, []);
        });
        $t->expectException(ConfigInvalid::class, static function () use ($mockHttp): void {
            new PersianPostEngine($mockHttp, ['iran-post' => ['name' => 'iran-post']]);
        });
    });

    $t->run('PersianPost کد رهگیری نامعتبر پرتاب می‌کند', function () use ($t, $makeEngine): void {
        $e = $makeEngine();
        $t->expectException(PersianPostEngineException::class, static function () use ($e): void {
            $e->track('');
        }, 'کد خالی');
        $t->expectException(PersianPostEngineException::class, static function () use ($e): void {
            $e->track('short');
        }, 'کد کوتاه');
    });

    $t->run('PersianPost track کد معتبر → TrackingResult (mock)', function () use ($t, $makeEngine): void {
        $e = $makeEngine();
        $r = $e->track('1234567890123');
        $t->assertTrue($r->delivered);
        $t->assertTrue($r->status !== '');
        $t->assertTrue(count($r->events) >= 1);
    });

    $t->run('PersianPost calculatePostage → PostageQuote با cost>0', function () use ($t, $makeEngine): void {
        $e = $makeEngine();
        $q = $e->calculatePostage(500, 'sepidhe', '1234567890', '8765432109');
        $t->assertSame(500, $q->weightGrams);
        $t->assertSame('sepidhe', $q->serviceType);
        $t->assertTrue($q->costRials > 0, 'هزینه باید مثبت باشد');
    });

    $t->run('PersianPost factory create(...) نمونهٔ کارا', function () use ($t, $mockHttp): void {
        $e = PersianPostEngineFactory::create($mockHttp, [
            'iran-post' => ['name' => 'iran-post', 'base_url' => 'https://api.post.ir/v1', 'token' => ''],
        ]);
        $t->assertTrue($e instanceof PersianPostEngine);
    });
};
