<?php

declare(strict_types=1);

use Tavaan\Engines\File\FileEngine;
use Tavaan\Engines\TemplateCompiler\CompiledTemplate;
use Tavaan\Engines\TemplateCompiler\TemplateCompilerEngine;
use Tavaan\Engines\TemplateCompiler\TemplateCompilerEngineFactory;
use Tavaan\Exception\Infrastructure\PathTraversal;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور TemplateCompiler (موتور ۹۹، گروه ۷b).
 *
 * PRESERVE XSS: {{ key }} → htmlspecialchars (ENT_QUOTES، UTF-8)؛ {{{ key }}} → خام.
 * SSTI-safe: {{ system('ls') }} اجرا نمی‌شود (ریجکس کلاس محدود، فقط [a-zA-Z0-9_.]).
 * ReDoS-safe: ۱۰هزار براکت در <۱۰۰ms. File DI (load/loadAndCompile با PathGuard) + cache.
 */
return static function (TestRunner $t): void {
    $mk = function (): array {
        $file = new FileEngine();
        $file->useRoot(sys_get_temp_dir() . '/tavaan-tc-' . bin2hex(random_bytes(3)));
        $file->register();
        $file->boot();
        $c = new TemplateCompilerEngine($file);
        $c->register();
        $c->boot();

        return [$c, $file];
    };

    // متادیفکت: کارخانه با تزریق FileEngine بدون TypeError سازنده می‌سازد.
    $t->run('TemplateCompiler factory با FileEngine بدون TypeError سازنده می‌سازد', function () use ($t, $mk): void {
        [, $file] = $mk();
        $e = TemplateCompilerEngineFactory::create($file);
        $t->assertInstanceOf(TemplateCompilerEngine::class, $e);
        $t->assertSame('engine.template-compiler', $e->manifest()->id);
    });

    // XSS PRESERVE: {{ x }} با <script> → escape.
    $t->run('TemplateCompiler {{ x }} مقدار XSS را escape می‌کند (PRESERVE)', function () use ($t, $mk): void {
        [$c] = $mk();
        $out = $c->render('{{ x }}', ['x' => '<script>']);
        $t->assertSame('&lt;script&gt;', $out, 'double-brace باید escape کند');
    });

    // {{{ x }}} → خام (عمدی).
    $t->run('TemplateCompiler {{{ x }}} مقدار خام برمی‌گرداند', function () use ($t, $mk): void {
        [$c] = $mk();
        $out = $c->render('{{{ x }}}', ['x' => '<b>bold</b>']);
        $t->assertSame('<b>bold</b>', $out, 'triple-brace خام');
    });

    // dot-notation: {{ user.email }}.
    $t->run('TemplateCompiler {{ user.email }} dot-notation', function () use ($t, $mk): void {
        [$c] = $mk();
        $out = $c->render('{{ user.email }}', ['user' => ['email' => 'a@b.c']]);
        $t->assertSame('a@b.c', $out);
    });

    // کلید غایب → رشتهٔ خالی.
    $t->run('TemplateCompiler کلید غایب رشتهٔ خالی برمی‌گرداند', function () use ($t, $mk): void {
        [$c] = $mk();
        $t->assertSame('', $c->render('{{ missing }}', []));
    });

    // SSTI-safe: {{ system('ls') }} اجرا نمی‌شود (ریجکس رد می‌کند → باقی می‌ماند).
    $t->run('TemplateCompiler {{ system(ls) }} اجرا نمی‌شود (SSTI-safe)', function () use ($t, $mk): void {
        [$c] = $mk();
        $out = $c->render("{{ system('ls') }}", []);
        // پرانتز/کوتیشن در کلاس کاراکتر نیست → تطبیق نمی‌خورد → عینی باقی می‌ماند.
        $t->assertTrue(str_contains($out, "system('ls')"), 'کد اجرا نمی‌شود، عینی می‌ماند');
        $t->assertFalse(str_contains($out, '.php'), 'نباید خروجی دستور باشد');
    });

    // ReDoS-safe: ۱۰هزار براکت در <۱۰۰ms.
    $t->run('TemplateCompiler ReDoS-safe: ۱۰هزار براکت در <۱۰۰ms', function () use ($t, $mk): void {
        [$c] = $mk();
        $template = str_repeat('{{ x }}', 10000);
        $start = hrtime(true);
        $out = $c->render($template, ['x' => 'A']);
        $elapsed = (hrtime(true) - $start) / 1e6; // ms
        $t->assertTrue($elapsed < 100, "رندر باید <۱۰۰ms باشد (elapsed={$elapsed}ms)");
        $t->assertSame(str_repeat('A', 10000), $out);
    });

    // compile/render تفکیک: compile → CompiledTemplate VO.
    $t->run('TemplateCompiler compile CompiledTemplate VO برمی‌گرداند', function () use ($t, $mk): void {
        [$c] = $mk();
        $compiled = $c->compile('سلام {{ x }}');
        $t->assertInstanceOf(CompiledTemplate::class, $compiled);
        $t->assertSame(hash('sha1', 'سلام {{ x }}'), $compiled->hash);
        $t->assertSame('سلام {{ x }}', $compiled->intermediate);
    });

    // render از CompiledTemplate.
    $t->run('TemplateCompiler render از CompiledTemplate', function () use ($t, $mk): void {
        [$c] = $mk();
        $compiled = $c->compile('{{ x }}');
        $t->assertSame('&lt;b&gt;', $c->render($compiled, ['x' => '<b>']));
    });

    // کش: compile دوم همان VO (cache hit).
    $t->run('TemplateCompiler compile کش hit برمی‌گرداند (instance یکسان)', function () use ($t, $mk): void {
        [$c] = $mk();
        $first = $c->compile('tpl-{{ x }}');
        $second = $c->compile('tpl-{{ x }}');
        $t->assertSame($first, $second, 'کش باید همان نمونه را برگرداند');
    });

    // کش روی دیسک: فایل .bin نوشته می‌شود (دادهٔ serialize‌شده، نه PHP قابل include).
    $t->run('TemplateCompiler کش دیسکی serialize شده (نه PHP قابل include)', function () use ($t, $mk): void {
        [$c, $file] = $mk();
        $c->compile('cache-test-{{ x }}');
        $hash = hash('sha1', 'cache-test-{{ x }}');
        $t->assertTrue($file->exists('cache/' . $hash . '.bin'), 'فایل کش باید موجود باشد');
        $content = $file->read('cache/' . $hash . '.bin');
        $t->assertTrue(str_starts_with($content, 'O:'), 'کش باید serialize شده باشد (Object)');
        $t->assertFalse(str_contains($content, '<?php'), 'کش نباید PHP قابل include باشد');
    });

    // load: قالب از دیسک با PathGuard.
    $t->run('TemplateCompiler load قالب را از دیسک بار می‌کند', function () use ($t, $mk): void {
        [$c, $file] = $mk();
        $file->write('home.tpl', 'سلام {{ x }}');
        $t->assertSame('سلام {{ x }}', $c->load('home.tpl'));
    });

    // load: تزریق مسیر `..` → PathTraversal.
    $t->run('TemplateCompiler load تزریق مسیر را با PathTraversal رد می‌کند', function () use ($t, $mk): void {
        [$c] = $mk();
        $t->expectException(PathTraversal::class, static function () use ($c): void {
            $c->load('../etc/passwd');
        }, 'تزریق مسیر باید رد شود');
    });

    // loadAndCompile: بارگذاری + کامپایل از دیسک.
    $t->run('TemplateCompiler loadAndCompile قالب را از دیسک کامپایل می‌کند', function () use ($t, $mk): void {
        [$c, $file] = $mk();
        $file->write('home.tpl', '{{ x }}');
        $compiled = $c->loadAndCompile('home.tpl');
        $t->assertInstanceOf(CompiledTemplate::class, $compiled);
        $t->assertSame('&lt;b&gt;', $c->render($compiled, ['x' => '<b>']));
    });

    // مانیفست: dependsOn = ['engine.file'] (real DI).
    $t->run('TemplateCompiler manifest dependsOn engine.file (real DI)', function () use ($t, $mk): void {
        [, $file] = $mk();
        $m = TemplateCompilerEngineFactory::create($file)->manifest();
        $t->assertSame(['engine.file'], $m->dependsOn);
        $t->assertSame('engine.template-compiler', $m->id);
    });
};
