<?php

declare(strict_types=1);

use Tavaan\Themes\Official\Official;
use Tavaan\Themes\Official\OfficialFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('Official بوت می‌شود', function () use ($t): void {
        $u = OfficialFactory::create();
        $u->register(); $u->boot();
        $t->assertTrue($u->isHealthy());
        $u->shutdown();
    });
};
