<?php

declare(strict_types=1);

use Tavaan\Tests\TestRunner;

/**
 * تست نقطهٔ ورود مستقل init.php موتور ErrorHandler (درون واحد).
 */
return static function (TestRunner $t): void {
    $initPath = __DIR__ . '/../init.php';

    $t->run('init.php درون فریمورک بی‌اثر است (return null)', function () use ($t, $initPath): void {
        $t->assertTrue(\defined('TAVAAN_KERNEL_ACTIVE'));
        $result = require $initPath;
        $t->assertTrue($result === null, 'init.php باید درون فریمورک null برگرداند');
    });

    $t->run('init.php دارای Framework Context Guard است', function () use ($t, $initPath): void {
        $src = (string) file_get_contents($initPath);
        $t->assertTrue(str_contains($src, 'TAVAAN_KERNEL_ACTIVE'));
        $t->assertTrue(str_contains($src, 'return null'));
    });
};
