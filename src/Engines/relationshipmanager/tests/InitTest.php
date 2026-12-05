<?php

declare(strict_types=1);

use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('RelationshipManagerEngine init.php درون فریمورک بی‌اثر است', function () use ($t): void {
        $t->assertTrue(\defined('TAVAAN_KERNEL_ACTIVE'));
        $r = require __DIR__ . '/../init.php';
        $t->assertTrue($r === null);
    });
};
