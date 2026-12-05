<?php

declare(strict_types=1);

use Tavaan\Engines\ErrorHandler\ErrorHandler;
use Tavaan\Engines\ErrorHandler\ErrorHandlerFactory;
use Tavaan\Engines\ErrorHandler\ErrorHandlerOptions;
use Tavaan\Engines\ErrorHandler\Enums\ErrorSeverity;
use Tavaan\Tests\TestRunner;

/**
 * تست اختصاصی موتور ErrorHandler (درون واحد — ساختار جدید.md، بخش ۱۱).
 */
return static function (TestRunner $t): void {
    $t->run('ErrorHandlerFactory نمونه می‌سازد و چرخهٔ عمر رعایت می‌شود', function () use ($t): void {
        $e = ErrorHandlerFactory::create();
        $t->assertSame('new', $e->state());
        $e->register();
        $e->boot();
        $t->assertTrue($e->isHealthy());
        $e->shutdown();
        $t->assertSame('shutdown', $e->state());
    });

    $t->run('ErrorHandlerOptions::fromArray و convertErrors=false', function () use ($t): void {
        $o = ErrorHandlerOptions::fromArray(['convert_errors' => false, 'log_path' => '/tmp/x.log']);
        $t->assertFalse($o->convertErrors());
        $t->assertSame('/tmp/x.log', $o->logPath);
        $e = new ErrorHandler($o);
        $e->register();
        $e->boot();
        // convertErrors=false → set_error_handler نصب نمی‌شود → isHealthy=false
        $t->assertFalse($e->isHealthy());
        $e->shutdown();
    });

    $t->run('ErrorSeverity::fromInt برچسب دوزبانه می‌دهد', function () use ($t): void {
        $t->assertSame('هشدار (warning)', ErrorSeverity::fromInt(\E_WARNING)->label());
        $t->assertSame('توجه (notice)', ErrorSeverity::fromInt(\E_NOTICE)->label());
        $t->assertSame('خطا (error)', ErrorSeverity::fromInt(\E_ERROR)->label());
        $t->assertSame('خطای ناشناخته', ErrorSeverity::fromInt(0)->label());
    });

    $t->run('manifest شناسهٔ engine.errorhandler است', function () use ($t): void {
        $t->assertSame('engine.errorhandler', ErrorHandlerFactory::create()->manifest()->id);
        $t->assertSame('مدیریت خطا', ErrorHandlerFactory::create()->manifest()->persianName);
    });
};
