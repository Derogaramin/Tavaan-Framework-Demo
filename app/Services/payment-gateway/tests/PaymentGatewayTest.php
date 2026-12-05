<?php

declare(strict_types=1);

use Tavaan\Services\PaymentGateway\PaymentGateway;
use Tavaan\Services\PaymentGateway\PaymentGatewayFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('PaymentGateway بوت می‌شود', function () use ($t): void {
        $u = PaymentGatewayFactory::create();
        $u->register(); $u->boot();
        $t->assertTrue($u->isHealthy());
        $u->shutdown();
    });
};
