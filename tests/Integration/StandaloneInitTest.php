<?php

declare(strict_types=1);

use Tavaan\Engines\ErrorHandler\ErrorHandler;
use Tavaan\Engines\ErrorHandler\ErrorHandlerFactory;
use Tavaan\Tests\TestRunner;

/**
 * تست یکپارچگی گام ۱-۳ — واحد کانونی چندفایتی errorhandler:
 * ۱) init.php درون فریمورک بی‌اثر است (return null).
 * ۲) موتور چندفایلی از طریق autoloader موتور-محور بارگذاری و بوت می‌شود.
 * ۳) init.php در حالت مستقل (زیرفرایند بدون Kernel) نمونه برمی‌گرداند.
 */

return static function (TestRunner $t): void {
    $initPath = dirname(__DIR__, 2) . '/src/Engines/errorhandler/init.php';
    $php = '/home/z/my-project/bin/php';

    // ۱) بی‌اثری درون فریمورک
    $t->run('init.php درون فریمورک بی‌اثر است (TAVAAN_KERNEL_ACTIVE → null)', function () use ($t, $initPath): void {
        $t->assertTrue(\defined('TAVAAN_KERNEL_ACTIVE'));
        $t->assertTrue(\TAVAAN_KERNEL_ACTIVE === true);
        $result = require $initPath;
        $t->assertTrue($result === null, 'init.php باید درون فریمورک null برگرداند');
    });

    // ۲) بارگذاری چندفایلی via autoloader + factory
    $t->run('موتور چندفایتی errorhandler از طریق autoloader بوت می‌شود', function () use ($t): void {
        $e = ErrorHandlerFactory::create();
        $e->register();
        $e->boot();
        $t->assertTrue($e->isHealthy());
        $t->assertSame('engine.errorhandler', $e->manifest()->id);
        $t->assertSame('مدیریت خطا', $e->manifest()->persianName);
        $e->shutdown();
        $t->assertFalse($e->isHealthy());
    });

    // ۳) حالت مستقل (زیرفرایند بدون Kernel)
    $t->run('init.php در حالت مستقل نمونهٔ ErrorHandler برمی‌گرداند', function () use ($t, $initPath, $php): void {
        $code = '$r = @require "' . $initPath . '"; echo $r === null ? "NULL" : get_class($r);';
        $cmd = $php . ' -d error_reporting=0 -r ' . escapeshellarg($code);
        $out = (string) shell_exec($cmd . ' 2>&1');
        $t->assertTrue(str_contains($out, 'Tavaan\\Engines\\ErrorHandler\\ErrorHandler'), 'خروجی زیرفرایند باید FQCN موتور باشد → ' . $out);
    });
};
