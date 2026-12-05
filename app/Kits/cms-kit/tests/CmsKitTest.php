<?php

declare(strict_types=1);

use Tavaan\Kits\CmsKit\CmsKit;
use Tavaan\Kits\CmsKit\CmsKitFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('CmsKit بوت می‌شود', function () use ($t): void {
        $u = CmsKitFactory::create();
        $u->register(); $u->boot();
        $t->assertTrue($u->isHealthy());
        $u->shutdown();
    });
};
