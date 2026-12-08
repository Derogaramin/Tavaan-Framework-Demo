<?php

declare(strict_types=1);

use Tavaan\Engines\File\FileEngine;
use Tavaan\Engines\TemplateCompiler\TemplateCompilerEngine;
use Tavaan\Engines\View\ViewEngine;
use Tavaan\Engines\View\ViewEngineFactory;
use Tavaan\Engines\View\ViewSnapshot;
use Tavaan\Exception\Configuration\ConfigInvalid;
use Tavaan\Exception\Theme\ViewNotFound;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور View (موتور ۴۲، گروه ۷b).
 *
 * HIGH: کارخانهٔ صفرآرگومان شکسته (TypeError) اصلاح شد — ViewEngine با
 * TemplateCompilerEngine ساخته می‌شود. share/make/addPath hub services.
 * XSS از طریق کامپایلر ({{ }} escape) حفظ می‌شود.
 */
return static function (TestRunner $t): void {
    $mk = function (): array {
        $file = new FileEngine();
        $file->useRoot(sys_get_temp_dir() . '/tavaan-view-' . bin2hex(random_bytes(3)));
        $file->register();
        $file->boot();
        $compiler = new TemplateCompilerEngine($file);
        $view = new ViewEngine($compiler, $file);
        $view->register();
        $view->boot();

        return [$view, $file, $compiler];
    };

    // متادیفکت: کارخانه با تزریق Compiler بدون TypeError سازنده می‌سازد.
    $t->run('View factory با Compiler بدون TypeError سازنده می‌سازد', function () use ($t, $mk): void {
        [, , $compiler] = $mk();
        $e = ViewEngineFactory::create($compiler);
        $t->assertInstanceOf(ViewEngine::class, $e);
        $t->assertSame('engine.view', $e->manifest()->id);
    });

    // رندر نما با داده + XSS از طریق کامپایلر ({{ }} escape).
    $t->run('View render با داده و XSS escape از طریق کامپایلر', function () use ($t, $mk): void {
        [$view] = $mk();
        $view->add('home', 'سلام {{ who }}');
        $t->assertSame('سلام توان', $view->render('home', ['who' => 'توان']));
        // XSS: {{ }} باید escape شود (واگذاری به کامپایلر).
        $out = $view->render('home', ['who' => '<script>']);
        $t->assertTrue(str_contains($out, '&lt;script&gt;'), 'مقدار باید escape شود');
        $t->assertFalse(str_contains($out, '<script>'), 'مقدار خام نباید باشد');
    });

    // exists: نما موجود/غایب.
    $t->run('View exists نما موجود/غایب را تشخیص می‌دهد', function () use ($t, $mk): void {
        [$view] = $mk();
        $view->add('home', 'x');
        $t->assertTrue($view->exists('home'));
        $t->assertFalse($view->exists('missing'));
    });

    // نمای غایب → ViewNotFound.
    $t->run('View render نمای غایب ViewNotFound پرتاب می‌کند', function () use ($t, $mk): void {
        [$view] = $mk();
        $t->expectException(ViewNotFound::class, static function () use ($view): void {
            $view->render('missing-view');
        }, 'نمای غایب باید رد شود');
    });

    // share(): دادهٔ مشترک در رندر بعدی ادغام می‌شود (اختصاصی برتری دارد).
    $t->run('View share دادهٔ مشترک را در رندر ادغام می‌کند', function () use ($t, $mk): void {
        [$view] = $mk();
        $view->add('home', 'who={{ who }} shared={{ shared }}');
        $view->share(['shared' => 'global']);
        $t->assertSame('who=A shared=global', $view->render('home', ['who' => 'A']));
        // دادهٔ اختصاصی بر shared برتری دارد.
        $view->share(['who' => 'override']);
        $t->assertSame('who=B shared=global', $view->render('home', ['who' => 'B']));
    });

    // make(): ViewSnapshot رندر معوق.
    $t->run('View make ViewSnapshot رندر معوق برمی‌گرداند', function () use ($t, $mk): void {
        [$view] = $mk();
        $view->add('home', 'سلام {{ who }}');
        $snap = $view->make('home', ['who' => 'توان']);
        $t->assertInstanceOf(ViewSnapshot::class, $snap);
        $t->assertSame('home', $snap->name);
        $t->assertSame('سلام توان', $snap->render());
    });

    // make(): نمای غایب → ViewNotFound هنگام render().
    $t->run('View make نمای غایب هنگام render ViewNotFound پرتاب می‌کند', function () use ($t, $mk): void {
        [$view] = $mk();
        $snap = $view->make('missing');
        $t->expectException(ViewNotFound::class, static function () use ($snap): void {
            $snap->render();
        }, 'نمای غایب باید رد شود');
    });

    // addPath: ثبت namespace فایلسیستمی + رندر از دیسک (PathGuard).
    $t->run('View addPath قالب را از دیسک با PathGuard بار می‌کند', function () use ($t, $mk): void {
        [$view, $file] = $mk();
        $file->write('themes/app/home.tpl', 'دیسک {{ x }}');
        $view->addPath('app', 'themes/app');
        $t->assertSame('دیسک ی', $view->render('app::home', ['x' => 'ی']));
        $t->assertTrue($view->exists('app::home'));
    });

    // addPath بدون File تزریق‌شده → ConfigInvalid.
    $t->run('View addPath بدون FileEngine ConfigInvalid پرتاب می‌کند', function () use ($t): void {
        $compiler = new TemplateCompilerEngine(new FileEngine());
        $view = new ViewEngine($compiler); // file = null
        $view->register();
        $view->boot();
        $t->expectException(ConfigInvalid::class, static function () use ($view): void {
            $view->addPath('app', 'themes/app');
        }, 'addPath بدون File باید رد شود');
        $view->shutdown();
    });

    // مانیفست: dependsOn = ['engine.template-compiler'] (real DI).
    $t->run('View manifest dependsOn engine.template-compiler (real DI)', function () use ($t, $mk): void {
        [, , $compiler] = $mk();
        $m = ViewEngineFactory::create($compiler)->manifest();
        $t->assertSame(['engine.template-compiler'], $m->dependsOn);
        $t->assertSame('engine.view', $m->id);
        $t->assertSame('نما', $m->persianName);
    });
};
