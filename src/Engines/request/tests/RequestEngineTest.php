<?php

declare(strict_types=1);

use Tavaan\Engines\Request\RequestConfig;
use Tavaan\Engines\Request\RequestEngine;
use Tavaan\Engines\Request\RequestEngineFactory;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور Request (موتور ۳۸، گروه ۷a).
 *
 * HIGH: fromGlobals با آرگومان‌های nullable قابل تزریق است (تست بدون $_SERVER واقعی).
 * body/jsonBody/cookie/file/bearerToken/isMethod/isSecure/clientIp/contentType/only/except.
 */
return static function (TestRunner $t): void {
    $t->run('Request factory بدون TypeError سازنده می‌سازد', function () use ($t): void {
        $e = RequestEngineFactory::create();
        $t->assertInstanceOf(RequestEngine::class, $e);
        $t->assertSame('engine.request', $e->manifest()->id);
    });

    // HIGH: fromGlobals تزریقی با آرایه‌های جعلی (بدون $_SERVER واقعی).
    $t->run('Request fromGlobals با آرایه‌های تزریقی کار می‌کند', function () use ($t): void {
        $req = RequestEngine::fromGlobals(
            ['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => '/users/42', 'HTTPS' => 'on'],
            ['page' => '3'],
            ['name' => 'امیر'],
            ['sid' => 'tok'],
            [],
            '{"x":1}',
        );
        $t->assertSame('POST', $req->method());
        $t->assertSame('/users/42', $req->path());
        $t->assertSame('3', $req->query('page'));
        $t->assertSame('امیر', $req->input('name'));
        $t->assertSame('tok', $req->cookie('sid'));
        $t->assertTrue($req->isSecure());
        $t->assertTrue($req->isMethod('post'), 'isMethod case-insensitive');
    });

    // درخواست خالی → GET /.
    $t->run('Request خالی (پیش‌فرض GET /) از fromGlobals', function () use ($t): void {
        $req = RequestEngine::fromGlobals([], [], [], [], [], '');
        $t->assertSame('GET', $req->method());
        $t->assertSame('/', $req->path());
        $t->assertFalse($req->isSecure());
    });

    // JSON body round-trip.
    $t->run('Request jsonBody بدنهٔ JSON را تجزیه می‌کند', function () use ($t): void {
        $req = RequestEngine::fromGlobals(['REQUEST_METHOD' => 'POST'], [], [], [], [], '{"a":1,"b":"x"}');
        $t->assertSame('{"a":1,"b":"x"}', $req->body());
        $t->assertSame(['a' => 1, 'b' => 'x'], $req->jsonBody());
    });

    // jsonBody نامعتبر → null.
    $t->run('Request jsonBody نامعتبر null برمی‌گرداند', function () use ($t): void {
        $req = RequestEngine::fromGlobals(['REQUEST_METHOD' => 'POST'], [], [], [], [], 'not-json');
        $t->assertNull($req->jsonBody());
    });

    // header case-insensitivity + bearerToken.
    $t->run('Request header case-insensitive + bearerToken', function () use ($t): void {
        $req = RequestEngine::fromGlobals(
            ['REQUEST_METHOD' => 'GET', 'HTTP_AUTHORIZATION' => 'Bearer abc123'],
        );
        $t->assertSame('Bearer abc123', $req->header('authorization'));
        $t->assertSame('abc123', $req->bearerToken());
        $req2 = RequestEngine::fromGlobals(['REQUEST_METHOD' => 'GET', 'HTTP_AUTHORIZATION' => 'Basic xyz']);
        $t->assertNull($req2->bearerToken(), 'غیر Bearer → null');
    });

    // clientIp با پراکسی مورداعتماد.
    $t->run('Request clientIp با پراکسی مورداعتماد (X-Forwarded-For)', function () use ($t): void {
        $cfg = new RequestConfig(trustedProxies: ['10.0.0.1']);
        $req = RequestEngine::fromGlobals(
            ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '10.0.0.1', 'HTTP_X_FORWARDED_FOR' => '203.0.113.5, 70.0.0.1'],
            null, null, null, null, null, $cfg,
        );
        $t->assertSame('203.0.113.5', $req->clientIp());
        // پراکسی نامعتبر → REMOTE_ADDR.
        $req2 = RequestEngine::fromGlobals(
            ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '8.8.8.8', 'HTTP_X_FORWARDED_FOR' => '203.0.113.5'],
            null, null, null, null, null, $cfg,
        );
        $t->assertSame('8.8.8.8', $req2->clientIp());
    });

    // only/except + all (merged query+post).
    $t->run('Request only/except/all (ادغام query+post)', function () use ($t): void {
        $req = RequestEngine::create('GET', '/x', ['a' => '1', 'b' => '2'], ['c' => '3', 'd' => '4']);
        $t->assertSame(['a' => '1', 'b' => '2', 'c' => '3', 'd' => '4'], $req->all());
        $t->assertSame(['a' => '1', 'c' => '3'], $req->only(['a', 'c']));
        $t->assertSame(['b' => '2', 'd' => '4'], $req->except(['a', 'c']));
    });

    // contentType + file accessor.
    $t->run('Request contentType و file accessor', function () use ($t): void {
        $req = RequestEngine::fromGlobals(['REQUEST_METHOD' => 'POST', 'CONTENT_TYPE' => 'multipart/form-data'], [], [], [], ['upload' => ['name' => 'a.txt', 'size' => 10]]);
        $t->assertSame('multipart/form-data', $req->contentType());
        $t->assertSame(['name' => 'a.txt', 'size' => 10], $req->file('upload'));
        $t->assertNull($req->file('missing'));
    });
};
