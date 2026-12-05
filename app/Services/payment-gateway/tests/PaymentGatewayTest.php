<?php

declare(strict_types=1);

use Tavaan\Services\PaymentGateway\Driver\PaymentDriver;
use Tavaan\Services\PaymentGateway\Enums\PaymentStatus;
use Tavaan\Services\PaymentGateway\PaymentGateway;
use Tavaan\Services\PaymentGateway\PaymentGatewayFactory;
use Tavaan\Services\PaymentGateway\PaymentRequest;
use Tavaan\Services\PaymentGateway\Exceptions\PaymentGatewayException;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('PaymentGateway بوت می‌شود و ۲ درایور ثبت می‌کند', function () use ($t): void {
        $u = PaymentGatewayFactory::create();
        $u->register();
        $u->boot();
        $t->assertTrue($u->isHealthy());
        $t->assertSame(['zarinpal', 'saman'], $u->driverNames());
        $u->shutdown();
    });

    $t->run('PaymentGateway: مانیفست v0.2.0', function () use ($t): void {
        $m = PaymentGatewayFactory::create()->manifest();
        $t->assertSame('service.payment-gateway', $m->id);
        $t->assertSame('0.2.0', $m->version);
        $t->assertSame('دروازهٔ پرداخت', $m->persianName);
    });

    $t->run('PaymentGateway: درخواست زرین‌پال → pending با مرجع zp-', function () use ($t): void {
        $u = PaymentGatewayFactory::create();
        $req = new PaymentRequest(50000, 'ord-1', '/payment/callback');
        $res = $u->process($req);
        $t->assertSame(PaymentStatus::Pending, $res->status);
        $t->assertSame('zp-ord-1', $res->gatewayRef);
        $t->assertTrue($res->message !== '');
    });

    $t->run('PaymentGateway: تأیید با تشخیص خودکار درایور (zp-/sm-)', function () use ($t): void {
        $u = PaymentGatewayFactory::create();
        $zp = $u->process(new PaymentRequest(10000, 'a1', '/cb'));
        $vzp = $u->verify($zp->gatewayRef);
        $t->assertTrue($vzp->isSuccess());
        $t->assertSame(PaymentStatus::Verified, $vzp->status);

        $sm = $u->process(new PaymentRequest(10000, 'b2', '/cb'), 'saman');
        $t->assertSame('sm-b2', $sm->gatewayRef);
        $vsm = $u->verify($sm->gatewayRef);
        $t->assertTrue($vsm->isSuccess());
    });

    $t->run('PaymentGateway: مبلغ نامعتبر → Failed', function () use ($t): void {
        $u = PaymentGatewayFactory::create();
        $res = $u->process(new PaymentRequest(0, 'x', '/cb'));
        $t->assertSame(PaymentStatus::Failed, $res->status);
        $t->assertFalse($res->isSuccess());
    });

    $t->run('PaymentGateway: درایور تکراری و ناشناخته رد می‌شود', function () use ($t): void {
        $u = PaymentGatewayFactory::create();
        $dup = new \Tavaan\Services\PaymentGateway\Driver\ZarinpalDriver();
        $t->expectException(PaymentGatewayException::class, static function () use ($u, $dup): void {
            $u->registerDriver($dup);
        }, 'ثبت درایور تکراری باید رد شود');
        $t->expectException(PaymentGatewayException::class, static function () use ($u): void {
            $u->driver('nope');
        }, 'درایور ناشناخته باید رد شود');
    });

    $t->run('PaymentGateway: رجوع نامعتبر → Failed', function () use ($t): void {
        $u = PaymentGatewayFactory::create();
        $res = $u->verify('garbage');
        $t->assertSame(PaymentStatus::Failed, $res->status);
    });
};
