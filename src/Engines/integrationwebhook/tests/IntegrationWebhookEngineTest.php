<?php

declare(strict_types=1);

use Tavaan\Engines\CacheEngine;
use Tavaan\Engines\Clock\ClockEngine;
use Tavaan\Engines\Config;
use Tavaan\Engines\Hashing\HashingEngine;
use Tavaan\Engines\HttpClient\HttpClientEngine;
use Tavaan\Engines\HttpClient\HttpTransport;
use Tavaan\Engines\IntegrationWebhook\IntegrationWebhookEngine;
use Tavaan\Engines\IntegrationWebhook\IntegrationWebhookEngineFactory;
use Tavaan\Engines\IntegrationWebhook\SignedWebhook;
use Tavaan\Engines\IntegrationWebhook\WebhookDelivery;
use Tavaan\Engines\IntegrationWebhook\WebhookScheme;
use Tavaan\Engines\IntegrationWebhook\WebhookUrl;
use Tavaan\Engines\IntegrationWebhook\Exceptions\IntegrationWebhookEngineException;
use Tavaan\Engines\Secret\SecretEngine;
use Tavaan\Exception\Configuration\ConfigNotFound;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور IntegrationWebhook (موتور ۱۲۳، گروه ۱۰).
 *
 * پوشش CRITICAL: ارسال خروجی با HttpTransport (NetworkGuard SSRF — رد metadata
 * 169.254/loopback 127.0.0.1)؛ https-only + سقف ۲۵۶KB. CRITICAL: ضد-replay —
 * verifySigned تلورانس ±۳۰۰s (Clock) + nonce با TTL (Cache). HIGH: راز از
 * SecretEngine (ConfigNotFound در غیبت)؛ HMAC/safeCompare به HashingEngine واگذار؛
 * parse شمای GitHub/Stripe. کارخانه.
 */

return static function (TestRunner $t): void {
    $mk = static function (?CacheEngine $cache = null): array {
        $hashing = new HashingEngine();
        $secret = new SecretEngine();
        $secret->set('webhook.signing_key', 'test-secret-key');
        $clock = new ClockEngine();

        return [$hashing, $secret, $clock, $cache];
    };

    // کارخانه + مانیفست + dependsOn.
    $t->run('Webhook factory با defaults سازنده می‌سازد و dependsOn درست است', function () use ($t): void {
        $e = IntegrationWebhookEngineFactory::create();
        $t->assertInstanceOf(IntegrationWebhookEngine::class, $e);
        $t->assertSame('engine.webhook', $e->manifest()->id);
        $t->assertSame(['engine.http-client', 'engine.hashing', 'engine.secret', 'engine.clock'], $e->manifest()->dependsOn);
    });

    // sign/verify با HashingEngine + SecretEngine.
    $t->run('Webhook sign/verify: HMAC از SecretEngine + safeCompare', function () use ($t, $mk): void {
        [$hashing, $secret, $clock] = $mk();
        $e = new IntegrationWebhookEngine(null, $hashing, $secret, $clock);
        $sig = $e->sign('{"event":"order"}');
        $t->assertSame(hash_hmac('sha256', '{"event":"order"}', 'test-secret-key'), $sig, 'مطابق HMAC خام');
        $t->assertTrue($e->verify('{"event":"order"}', $sig));
        $t->assertFalse($e->verify('{"event":"order"}', 'bad-signature'));
        $t->assertFalse($e->verify('{"event":"tampered"}', $sig), 'بار دستکاری‌شده رد شود');
    });

    // راز مفقود → ConfigNotFound.
    $t->run('Webhook HIGH secret: راز مفقود → ConfigNotFound از SecretEngine', function () use ($t): void {
        $e = new IntegrationWebhookEngine(null, new HashingEngine(), new SecretEngine(), new ClockEngine());
        $t->expectException(ConfigNotFound::class, static function () use ($e): void {
            $e->sign('x');
        });
    });

    // ارسال خروجی: سرآیند امضا + تطابق.
    $t->run('Webhook CRITICAL deliver: سرآیند X-Webhook-Signature sha256=<hmac> ارسال می‌شود', function () use ($t, $mk): void {
        [$hashing, $secret, $clock] = $mk();
        $spy = new class implements HttpTransport {
            /** @var array<string, string|int> */
            public array $headers = [];
            public string $body = '';
            public function request(string $method, string $url, ?string $body = null, array $headers = [], ?int $timeout = null): array {
                $this->headers = $headers; $this->body = (string) $body;
                return ['status' => 200, 'body' => 'ok', 'headers' => []];
            }
            public function get(string $url, array $headers = []): array { return $this->request('GET', $url, null, $headers); }
            public function post(string $url, string $body, array $headers = []): array { return $this->request('POST', $url, $body, $headers); }
            public function postJson(string $url, array $data, array $headers = []): array { return $this->request('POST', $url, (string) json_encode($data), $headers); }
        };
        $e = new IntegrationWebhookEngine($spy, $hashing, $secret, $clock);
        $delivery = $e->deliver('https://example.com/hook', '{"event":"x"}');
        $t->assertInstanceOf(WebhookDelivery::class, $delivery);
        $t->assertSame(200, $delivery->status);
        $expected = 'sha256=' . hash_hmac('sha256', '{"event":"x"}', 'test-secret-key');
        $t->assertSame($expected, $spy->headers['X-Webhook-Signature'] ?? '', 'سرآیند امضا مطابق HMAC');
    });

    // SSRF: metadata + loopback رد — لایهٔ اول: WebhookUrl::validate (DOC-FOLLOWUP-023،
    // استثنا IntegrationWebhookEngineException قبل از transport)؛ لایهٔ دوم: NetworkGuard
    // در HttpTransport (allowLoopback=false) در زمان اتصال — دفاع در عمق.
    $t->run('Webhook CRITICAL SSRF: deliver به 169.254.169.254 و 127.0.0.1 مسدود (URL-layer DOC-FOLLOWUP-023)', function () use ($t, $mk): void {
        [$hashing, $secret, $clock] = $mk();
        $http = new HttpClientEngine(); // allowLoopback=false — لایهٔ دوم (NetworkGuard)
        $e = new IntegrationWebhookEngine($http, $hashing, $secret, $clock);
        $t->expectException(IntegrationWebhookEngineException::class, static function () use ($e): void {
            $e->deliver('https://169.254.169.254/', '{}');
        }, 'metadata IP در لایهٔ URL مسدود');
        $t->expectException(IntegrationWebhookEngineException::class, static function () use ($e): void {
            $e->deliver('https://127.0.0.1:6379/', '{}');
        }, 'loopback در لایهٔ URL مسدود');
    });

    // https-only: http رد.
    $t->run('Webhook HIGH https-only: deliver به http رد می‌شود', function () use ($t, $mk): void {
        [$hashing, $secret, $clock] = $mk();
        $e = new IntegrationWebhookEngine(new HttpClientEngine(), $hashing, $secret, $clock);
        $t->expectException(IntegrationWebhookEngineException::class, static function () use ($e): void {
            $e->deliver('http://example.com/', '{}');
        });
    });

    // payload > 256KB رد.
    $t->run('Webhook CRITICAL size: بدنه > 256KB رد می‌شود', function () use ($t, $mk): void {
        [$hashing, $secret, $clock] = $mk();
        $spy = new class implements HttpTransport {
            public function request(string $method, string $url, ?string $body = null, array $headers = [], ?int $timeout = null): array { return ['status' => 200, 'body' => '', 'headers' => []]; }
            public function get(string $url, array $headers = []): array { return ['status' => 200, 'body' => '', 'headers' => []]; }
            public function post(string $url, string $body, array $headers = []): array { return ['status' => 200, 'body' => '', 'headers' => []]; }
            public function postJson(string $url, array $data, array $headers = []): array { return ['status' => 200, 'body' => '', 'headers' => []]; }
        };
        $e = new IntegrationWebhookEngine($spy, $hashing, $secret, $clock);
        $big = str_repeat('x', 262145);
        $t->expectException(IntegrationWebhookEngineException::class, static function () use ($e, $big): void {
            $e->deliver('https://example.com/', $big);
        });
    });

    // inbound GitHub: امضای درست پذیرفته، دستکاری‌شده رد.
    $t->run('Webhook verifySigned GitHub: امضای درست پذیرفته، دستکاری رد', function () use ($t, $mk): void {
        [$hashing, $secret, $clock] = $mk();
        $e = new IntegrationWebhookEngine(null, $hashing, $secret, $clock);
        $body = '{"event":"push"}';
        $sig = 'sha256=' . hash_hmac('sha256', $body, 'test-secret-key');
        $ok = $e->verifySigned($body, ['X-Hub-Signature-256' => $sig], null, WebhookScheme::Github);
        $t->assertInstanceOf(SignedWebhook::class, $ok);
        $t->assertTrue($ok->verified, 'امضای درست پذیرفته');
        $bad = $e->verifySigned(strrev($body), ['X-Hub-Signature-256' => $sig], null, WebhookScheme::Github);
        $t->assertFalse($bad->verified, 'بار دستکاری‌شده رد');
    });

    // Stripe stale timestamp رد.
    $t->run('Webhook verifySigned Stripe: مهر زمانی تلورانس خارج رد می‌شود', function () use ($t, $mk): void {
        [$hashing, $secret, $clock] = $mk();
        $e = new IntegrationWebhookEngine(null, $hashing, $secret, $clock);
        $body = '{"event":"charge"}';
        $stale = $clock->timestamp() - 600;
        $mac = hash_hmac('sha256', $stale . '.' . $body, 'test-secret-key');
        $header = 't=' . $stale . ',v1=' . $mac;
        $t->expectException(IntegrationWebhookEngineException::class, static function () use ($e, $body, $header): void {
            $e->verifySigned($body, ['Stripe-Signature' => $header], null, WebhookScheme::Stripe);
        }, 'timestamp تلورانس خارج');
    });

    // replay: nonce تکراری رد (Stripe — timestamp-bearing).
    $t->run('Webhook CRITICAL replay: nonce تکراری در پنجره رد می‌شود (Cache)', function () use ($t, $mk): void {
        [$hashing, $secret, $clock] = $mk();
        $cache = new CacheEngine();
        $e = new IntegrationWebhookEngine(null, $hashing, $secret, $clock, $cache);
        $body = '{"event":"charge"}';
        $ts = $clock->timestamp();
        $mac = hash_hmac('sha256', $ts . '.' . $body, 'test-secret-key');
        $header = 't=' . $ts . ',v1=' . $mac;
        $first = $e->verifySigned($body, ['Stripe-Signature' => $header], null, WebhookScheme::Stripe);
        $t->assertTrue($first->verified, 'اولین بار پذیرفته');
        $t->expectException(IntegrationWebhookEngineException::class, static function () use ($e, $body, $header): void {
            $e->verifySigned($body, ['Stripe-Signature' => $header], null, WebhookScheme::Stripe);
        }, 'replay شناسایی شود');
    });

    // VOs + WebhookUrl.
    $t->run('Webhook VOs: WebhookUrl/Scheme/Delivery ساختار درست', function () use ($t): void {
        $u = WebhookUrl::validate('https://api.example.com/hook');
        $t->assertTrue($u->https);
        $t->assertSame('api.example.com', $u->host);
        $t->expectException(IntegrationWebhookEngineException::class, static function (): void {
            WebhookUrl::validate('ftp://x.com/');
        });
        $d = new WebhookDelivery('https://x.com/', '{}', 200, 'ok', 123);
        $t->assertTrue($d->isOk());
        $t->assertSame(WebhookScheme::Github, WebhookScheme::from('github'));
    });

    // DOC-FOLLOWUP-023: گارد SSRF لایهٔ URL — cloud metadata + loopback در validate رد.
    $t->run('Webhook SSRF (DOC-FOLLOWUP-023): validate به 169.254.169.254 و 127.0.0.1 رد می‌شود', function () use ($t): void {
        $t->expectException(IntegrationWebhookEngineException::class, static function (): void {
            WebhookUrl::validate('https://169.254.169.254/');
        }, 'cloud metadata literal مسدود');
        $t->expectException(IntegrationWebhookEngineException::class, static function (): void {
            WebhookUrl::validate('https://127.0.0.1/');
        }, 'loopback literal مسدود');
    });

    // DOC-FOLLOWUP-023: RFC 1918 + 0/8 + CGNAT + IPv6 loopback/link-local/ULA/mapped مسدود.
    $t->run('Webhook SSRF: محدوده‌های خصوصی IPv4/IPv6 در validate رد می‌شوند', function () use ($t): void {
        $blocked = [
            'https://10.1.2.3/',              // RFC 1918 10/8
            'https://172.16.0.9/',            // RFC 1918 172.16/12
            'https://192.168.1.10/',          // RFC 1918 192.168/16
            'https://0.0.0.0/',               // this-network
            'https://100.64.1.2/',            // CGNAT 100.64/10
            'https://[::1]/',                 // IPv6 loopback
            'https://[::ffff:127.0.0.1]/',    // IPv4-mapped → loopback
            'https://[fe80::1]/',             // IPv6 link-local
            'https://[fd00::1]/',             // IPv6 ULA fc00::/7
        ];
        foreach ($blocked as $bad) {
            $t->expectException(IntegrationWebhookEngineException::class, static function () use ($bad): void {
                WebhookUrl::validate($bad);
            }, 'IP خصوصی مسدود: ' . $bad);
        }
        // 172.66/16 عمومی (نه 172.16/12) — تطبیق رشته‌ای نباید عمومی را مسدود کند.
        $public172 = WebhookUrl::validate('https://172.66.147.243/');
        $t->assertSame('172.66.147.243', $public172->host, 'CIDR باینری — 172.66 عمومی بماند');
    });

    // DOC-FOLLOWUP-023: IP literal عمومی پذیرفته؛ hostname غیرقابل‌حل fail-open
    // (رفتار مکالمه‌های پیشین حفظ — لایهٔ دوم NetworkGuard در زمان ارسال تصمیم می‌گیرد).
    $t->run('Webhook SSRF: IP عمومی پذیرفته + hostname غیرقابل‌حل fail-open', function () use ($t): void {
        $u = WebhookUrl::validate('https://1.1.1.1/hook');
        $t->assertTrue($u->https);
        $t->assertSame('1.1.1.1', $u->host);
        $public = WebhookUrl::validate('https://example.com/hook');
        $t->assertSame('example.com', $public->host);
        $noDns = WebhookUrl::validate('https://api.example.com/hook');
        $t->assertSame('api.example.com', $noDns->host);
    });
};
