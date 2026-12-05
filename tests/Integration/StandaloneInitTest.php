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
    // PHP_BINARY به‌جای مسیر هاردکد سندباکس — روی ویندوز/لینوکس یکسان کار می‌کند.
    $php = PHP_BINARY;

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

    // ۳) حالت مستقل (زیرفرایند بدون Kernel) — proc_open آرایه‌ای برای عبور از cmd.exe
    //    روی ویندوز: شکل آرایه‌ای به‌جای عبور از shell، هر آرگومان را جدا می‌دهد و با
    //    مسیرهای دارای فاصله (مثل "C:\Program Files\PHP") درست کار می‌کند.
    $t->run('init.php در حالت مستقل نمونهٔ ErrorHandler برمی‌گرداند', function () use ($t, $initPath, $php): void {
        $tmp = tempnam(sys_get_temp_dir(), 'tavaan_init_') . '.php';
        file_put_contents(
            $tmp,
            '<?php $r = @require ' . var_export($initPath, true) . '; echo $r === null ? "NULL" : get_class($r);'
        );
        $pipes = [];
        $proc = @proc_open(
            [$php, '-d', 'error_reporting=0', $tmp],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes
        );
        $out = is_resource($proc) ? (string) stream_get_contents($pipes[1]) : '';
        if (is_resource($proc)) {
            fclose($pipes[0]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            proc_close($proc);
        }
        @unlink($tmp);
        $t->assertTrue(str_contains($out, 'Tavaan\\Engines\\ErrorHandler\\ErrorHandler'), 'خروجی زیرفرایند باید FQCN موتور باشد → ' . $out);
    });
};
