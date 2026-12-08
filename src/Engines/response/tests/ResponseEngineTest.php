<?php

declare(strict_types=1);

use Tavaan\Engines\Response\ResponseConfig;
use Tavaan\Engines\Response\ResponseEngine;
use Tavaan\Engines\Response\ResponseEngineFactory;
use Tavaan\Engines\Response\SetCookie;
use Tavaan\Exception\Http\HeaderInjection;
use Tavaan\Exception\Http\InvalidStatus;
use Tavaan\Exception\Http\OpenRedirect;
use Tavaan\Exception\Infrastructure\Json as JsonError;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور Response (موتور ۳۹، گروه ۷a).
 *
 * CRITICAL: مهار تزریق هدر (CRLF) در نام/مقدار (هر دو \r\n و \n تنها).
 * HIGH: اعتبارسنجی وضعیت ۱۰۰..۵۹۹؛ JSON_THROW_ON_ERROR (بدون fallback خاموش).
 * HIGH: بازهدایت باز (open redirect) رد می‌شود؛ هدرهای امنیتی قابل تنظیم.
 */
return static function (TestRunner $t): void {
    // متادیفکت: کارخانه بدون آرگومان سازنده می‌سازد.
    $t->run('Response factory بدون TypeError سازنده می‌سازد', function () use ($t): void {
        $e = ResponseEngineFactory::create();
        $t->assertInstanceOf(ResponseEngine::class, $e);
        $t->assertSame('engine.response', $e->manifest()->id);
    });

    // CRITICAL: تزریق هدر با \r\n در مقدار رد می‌شود.
    $t->run('Response CRLF در مقدار هدر رد می‌شود (Set-Cookie injection)', function () use ($t): void {
        $t->expectException(HeaderInjection::class, static function (): void {
            ResponseEngine::make(200, '', ['X-Test' => "foo\r\nSet-Cookie: evil=1"]);
        }, 'CRLF در مقدار باید رد شود');
    });

    // CRITICAL: تزریق هدر با \n تنها در نام رد می‌شود.
    $t->run('Response bare \\n در نام هدر رد می‌شود', function () use ($t): void {
        $t->expectException(HeaderInjection::class, static function (): void {
            ResponseEngine::make(200, '', ["evil\nX" => 'v']);
        }, '\\n تنها در نام باید رد شود');
        $t->expectException(HeaderInjection::class, static function (): void {
            (new ResponseEngine())->withHeader('X-Bad', "a\nb");
        }, 'withHeader CRLF باید رد شود');
    });

    // HIGH: وضعیت نامعتبر رد می‌شود.
    $t->run('Response کد وضعیت نامعتبر رد می‌شود (0/999/منفی)', function () use ($t): void {
        $t->expectException(InvalidStatus::class, static function (): void {
            ResponseEngine::make(0, '');
        }, 'status 0 باید رد شود');
        $t->expectException(InvalidStatus::class, static function (): void {
            ResponseEngine::make(999, '');
        }, 'status 999 باید رد شود');
        $t->expectException(InvalidStatus::class, static function (): void {
            ResponseEngine::make(-1, '');
        }, 'status منفی باید رد شود');
    });

    // HIGH: JSON_THROW_ON_ERROR — شکست کدگذاری استثنا می‌دهد (نه fallback '{}').
    $t->run('Response JSON شکست کدگذاری استثنا می‌دهد (نه fallback خاموش)', function () use ($t): void {
        $bad = new class implements \JsonSerializable {
            public function jsonSerialize(): mixed
            {
                throw new \JsonException('bad');
            }
        };
        $t->expectException(JsonError::class, static function () use ($bad): void {
            (new ResponseEngine())->json(['x' => $bad]);
        }, 'JSON شکست باید JsonError باشد');
    });

    // HIGH: JSON موفق + content-type.
    $t->run('Response JSON موفق content-type و بدنهٔ صحیح دارد', function () use ($t): void {
        $r = (new ResponseEngine())->json(['name' => 'توان']);
        $t->assertSame('application/json; charset=utf-8', $r->header('content-type'));
        $t->assertSame('{"name":"توان"}', $r->body());
    });

    // HIGH: بازهدایت به میزبان خارجی رد می‌شود (open redirect).
    $t->run('Response بازهدایت به میزبان خارجی رد می‌شود (open redirect)', function () use ($t): void {
        $t->expectException(OpenRedirect::class, static function (): void {
            (new ResponseEngine())->redirect('https://evil.com/path');
        }, 'میزبان خارجی باید رد شود');
        $t->expectException(OpenRedirect::class, static function (): void {
            (new ResponseEngine())->redirect('//evil.com');
        }, 'نسبی به‌پروتکل باید رد شود');
    });

    // HIGH: بازهدایت به مسیر داخلی مجاز است + allowlist.
    $t->run('Response بازهدایت داخلی مجاز + allowlist میزبان', function () use ($t): void {
        $r = (new ResponseEngine())->redirect('/dashboard');
        $t->assertSame(302, $r->status());
        $t->assertSame('/dashboard', $r->header('location'));
        $cfg = new ResponseConfig(redirectAllowlist: ['trusted.example']);
        $r2 = (new ResponseEngine(200, '', [], [], $cfg))->redirect('https://trusted.example/back');
        $t->assertSame('https://trusted.example/back', $r2->header('location'));
        $t->expectException(InvalidStatus::class, static function (): void {
            (new ResponseEngine())->redirect('/x', 200);
        }, 'وضعیت بازهدایت غیر ۳xx باید رد شود');
    });

    // HIGH: هدرهای امنیتی قابل تنظیم.
    $t->run('Response هدرهای امنیتی CSP/HSTS/XFO/NoSniff/NoStore', function () use ($t): void {
        $r = (new ResponseEngine())
            ->withCsp("default-src 'self'")
            ->withHsts(31536000)
            ->withXFrameOptions('DENY')
            ->withNoSniff()
            ->withNoStore();
        $t->assertSame("default-src 'self'", $r->header('content-security-policy'));
        $t->assertSame('max-age=31536000', $r->header('strict-transport-security'));
        $t->assertSame('DENY', $r->header('x-frame-options'));
        $t->assertSame('nosniff', $r->header('x-content-type-options'));
        $t->assertSame('no-store, no-cache, must-revalidate', $r->header('cache-control'));
    });

    // render round-trip + header-name casing canonical.
    $t->run('Response render round-trip پایدار + یکپارچه‌سازی نام هدر', function () use ($t): void {
        $r = ResponseEngine::make(200, 'hi', ['content-type' => 'text/plain', 'x-frame-options' => 'DENY']);
        $rendered = $r->render();
        $t->assertTrue(str_contains($rendered, 'HTTP/1.1 200'));
        $t->assertTrue(str_contains($rendered, 'Content-Type: text/plain'), 'نام هدر یکپارچه شود');
        $t->assertTrue(str_contains($rendered, 'X-Frame-Options: DENY'));
        $t->assertTrue(str_contains($rendered, "\r\n\r\nhi"));
        // کوکی در render.
        $rc = (new ResponseEngine())->cookie(new SetCookie('sid', 'abc'));
        $t->assertTrue(str_contains($rc->render(), 'Set-Cookie: sid=abc'));
        $t->assertTrue(str_contains($rc->render(), 'HttpOnly'));
    });
};
