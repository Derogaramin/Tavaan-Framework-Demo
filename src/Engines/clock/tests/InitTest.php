<?php

declare(strict_types=1);

use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('ClockEngine init.php درون فریمورک بی‌اثر است', function () use ($t): void {
        $t->assertTrue(\defined('TAVAAN_KERNEL_ACTIVE'));
        $r = require __DIR__ . '/../init.php';
        $t->assertTrue($r === null);
    });

    $t->run('ClockEngine init.php دارای Framework Context Guard است', function () use ($t): void {
        $src = (string) file_get_contents(__DIR__ . '/../init.php');
        $t->assertTrue(str_contains($src, 'TAVAAN_KERNEL_ACTIVE'));
        $t->assertTrue(str_contains($src, 'return null'));
    });
};
