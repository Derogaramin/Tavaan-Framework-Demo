<?php

declare(strict_types=1);

use Tavaan\Engines\File\FileEngine;
use Tavaan\Engines\TemplateCompiler\TemplateCompilerEngine;
use Tavaan\Engines\Theme\ThemeEngine;
use Tavaan\Engines\Theme\ThemeEngineFactory;
use Tavaan\Engines\View\ViewEngine;
use Tavaan\Exception\Infrastructure\PathTraversal;
use Tavaan\Exception\Theme\ViewNotFound;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور Theme (موتور ۴۳، گروه ۷b).
 *
 * HIGH: FileEngine تزریق می‌شود — addThemePath + resolve از دیسک (PathGuard).
 * زنجیرهٔ fallback (فعال → والد → پیش‌فرض) حفظ شد. View bridge (اختیاری).
 */
return static function (TestRunner $t): void {
    $mk = function (): array {
        $file = new FileEngine();
        $file->useRoot(sys_get_temp_dir() . '/tavaan-theme-' . bin2hex(random_bytes(3)));
        $file->register();
        $file->boot();
        $view = new ViewEngine(new TemplateCompilerEngine($file), $file);
        $theme = new ThemeEngine($file, $view);
        $theme->register();
        $theme->boot();

        return [$theme, $file, $view];
    };

    // متادیفکت: کارخانه با تزریق File بدون TypeError سازنده می‌سازد.
    $t->run('Theme factory با FileEngine بدون TypeError سازنده می‌سازد', function () use ($t, $mk): void {
        [, $file] = $mk();
        $e = ThemeEngineFactory::create($file);
        $t->assertInstanceOf(ThemeEngine::class, $e);
        $t->assertSame('engine.theme', $e->manifest()->id);
    });

    // fallback: use('dark','default') + addView → resolve از default هنگام غیبت dark.
    $t->run('Theme fallback زنجیرهٔ فعال→والد→پیش‌فرض', function () use ($t, $mk): void {
        [$theme] = $mk();
        $theme->addView('default', 'layout', '<main>{{ body }}</main>');
        $theme->addView('dark', 'accent', 'سرمه‌ای');
        $theme->use('dark', 'default');
        $t->assertSame('سرمه‌ای', $theme->resolve('accent'), 'از تم فعال');
        $t->assertSame('<main>{{ body }}</main>', $theme->resolve('layout'), 'ارث‌بری از default');
    });

    // resolve نمای غایب → ViewNotFound.
    $t->run('Theme resolve نمای غایب ViewNotFound پرتاب می‌کند', function () use ($t, $mk): void {
        [$theme] = $mk();
        $theme->use('dark', 'default');
        $t->expectException(ViewNotFound::class, static function () use ($theme): void {
            $theme->resolve('none');
        }, 'نمای غایب باید رد شود');
    });

    // addThemePath: resolve از دیسک تم فعال.
    $t->run('Theme addThemePath قالب را از دیسک تم فعال بار می‌کند', function () use ($t, $mk): void {
        [$theme, $file] = $mk();
        $file->write('themes/dark/home.tpl', 'تم تیره {{ x }}');
        $theme->addThemePath('dark', 'themes/dark');
        $theme->use('dark');
        $t->assertSame('تم تیره {{ x }}', $theme->resolve('home'), 'از دیسک تم فعال');
    });

    // resolve از دیسک با تزریق مسیر `..` → PathTraversal.
    $t->run('Theme resolve تزریق مسیر را با PathTraversal رد می‌کند', function () use ($t, $mk): void {
        [$theme, $file] = $mk();
        $theme->addThemePath('dark', 'themes/dark');
        $theme->use('dark');
        // ../../etc/passwd از themes/dark و themes بیرون می‌زند → PathTraversal.
        $t->expectException(PathTraversal::class, static function () use ($theme): void {
            $theme->resolve('../../etc/passwd');
        }, 'تزریق مسیر باید رد شود');
    });

    // View bridge: use() مسیر تم را به View::addPath واگذار می‌کند (اگر View تزریق شده).
    $t->run('Theme use مسیر تم را به View addPath واگذار می‌کند', function () use ($t, $mk): void {
        [$theme, $file, $view] = $mk();
        $file->write('themes/dark/home.tpl', 'پل {{ x }}');
        $theme->addThemePath('dark', 'themes/dark');
        $theme->use('dark');
        // View حالا namespace dark را می‌شناسد و قالب را از دیسک رندر می‌کند.
        $t->assertSame('پل ی', $view->render('dark::home', ['x' => 'ی']));
    });

    // مانیفست: dependsOn = ['engine.file', 'engine.view'] (View bridge در stack).
    $t->run('Theme manifest dependsOn engine.file+engine.view (real DI)', function () use ($t, $mk): void {
        [, $file] = $mk();
        $m = ThemeEngineFactory::create($file)->manifest();
        $t->assertTrue(in_array('engine.file', $m->dependsOn, true), 'file real');
        $t->assertTrue(in_array('engine.view', $m->dependsOn, true), 'view bridge real');
    });
};
