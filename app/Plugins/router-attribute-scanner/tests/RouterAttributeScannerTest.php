<?php

declare(strict_types=1);

use Tavaan\Plugins\RouterAttributeScanner\RouterAttributeScanner;
use Tavaan\Plugins\RouterAttributeScanner\RouterAttributeScannerFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('RouterAttributeScanner بوت می‌شود', function () use ($t): void {
        $u = RouterAttributeScannerFactory::create();
        $u->register(); $u->boot();
        $t->assertTrue($u->isHealthy());
        $u->shutdown();
    });
};
