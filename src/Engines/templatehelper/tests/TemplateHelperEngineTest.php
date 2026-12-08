<?php

declare(strict_types=1);

use Tavaan\Engines\Asset\AssetEngine;
use Tavaan\Engines\CacheEngine;
use Tavaan\Engines\Clock\ClockEngine;
use Tavaan\Engines\Csrf\CsrfEngine;
use Tavaan\Engines\File\FileEngine;
use Tavaan\Engines\Router\RouterEngine;
use Tavaan\Engines\Session\SessionConfig;
use Tavaan\Engines\Session\SessionEngine;
use Tavaan\Engines\TemplateHelper\TemplateHelperEngine;
use Tavaan\Engines\TemplateHelper\TemplateHelperEngineFactory;
use Tavaan\Engines\Translation\TranslationEngine;
use Tavaan\Engines\UrlGenerator\UrlGeneratorEngine;
use Tavaan\Exception\Configuration\ConfigInvalid;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور TemplateHelper (موتور ۱۰۰، گروه ۷b).
 *
 * HIGH: CsrfEngine تزریق می‌شود — csrfField() نام صحیح _csrf_token + توکن واقعی.
 * helper‌های url/asset/trans/method_field/old به موتورهای واقعی واگذار می‌شوند.
 */
return static function (TestRunner $t): void {
    $mkCsrf = function (): CsrfEngine {
        $session = new SessionEngine(new CacheEngine(), new SessionConfig());
        $session->start();

        return new CsrfEngine($session, new ClockEngine());
    };

    // متادیفکت: کارخانه با تزریق Csrf بدون TypeError سازنده می‌سازد.
    $t->run('TemplateHelper factory با Csrf بدون TypeError سازنده می‌سازد', function () use ($t, $mkCsrf): void {
        $e = TemplateHelperEngineFactory::create($mkCsrf());
        $t->assertInstanceOf(TemplateHelperEngine::class, $e);
        $t->assertSame('engine.template-helper', $e->manifest()->id);
    });

    // e() escape امن HTML.
    $t->run('TemplateHelper e مقدار را escape می‌کند', function () use ($t, $mkCsrf): void {
        $h = new TemplateHelperEngine($mkCsrf());
        $t->assertSame('&lt;b&gt;', $h->e('<b>'));
        $t->assertSame('&quot;x&quot;', $h->e('"x"'));
    });

    // csrfField() نام صحیح _csrf_token + توکن واقعی (نه _csrf قدیمی).
    $t->run('TemplateHelper csrfField نام _csrf_token و توکن واقعی', function () use ($t, $mkCsrf): void {
        $h = new TemplateHelperEngine($mkCsrf());
        $field = $h->csrfField();
        $t->assertTrue(str_contains($field, 'name="_csrf_token"'), 'نام صحیح _csrf_token');
        $t->assertFalse(str_contains($field, 'name="_csrf"'), 'نام قدیمی _csrf نباید باشد');
        $t->assertTrue(str_contains($field, 'value="'), 'توکن واقعی');
        $t->assertTrue(str_contains($field, '<input type="hidden"'));
    });

    // method_field().
    $t->run('TemplateHelper method_field فیلد _method می‌سازد', function () use ($t, $mkCsrf): void {
        $h = new TemplateHelperEngine($mkCsrf());
        $t->assertSame('<input type="hidden" name="_method" value="PUT">', $h->method_field('PUT'));
        $t->assertSame('<input type="hidden" name="_method" value="DELETE">', $h->method_field('delete'));
    });

    // url() واگذاری به UrlGenerator.
    $t->run('TemplateHelper url به UrlGenerator واگذار می‌کند', function () use ($t, $mkCsrf): void {
        $router = new RouterEngine();
        $router->add('GET', '/users/{id}', 'users.show');
        $gen = new UrlGeneratorEngine($router);
        $h = new TemplateHelperEngine($mkCsrf(), $gen);
        $t->assertSame('/users/42', $h->url('users.show', ['id' => 42]));
    });

    // url() بدون UrlGenerator → ConfigInvalid.
    $t->run('TemplateHelper url بدون UrlGenerator ConfigInvalid پرتاب می‌کند', function () use ($t, $mkCsrf): void {
        $h = new TemplateHelperEngine($mkCsrf());
        $t->expectException(ConfigInvalid::class, static function () use ($h): void {
            $h->url('users.show');
        }, 'بدون UrlGenerator باید رد شود');
    });

    // asset() واگذاری به AssetEngine.
    $t->run('TemplateHelper asset به AssetEngine واگذار می‌کند', function () use ($t, $mkCsrf): void {
        $file = new FileEngine();
        $file->useRoot(sys_get_temp_dir() . '/tavaan-th-' . bin2hex(random_bytes(3)));
        $file->register();
        $file->boot();
        $file->write('css/app.css', 'body{color:red}');
        $asset = new AssetEngine($file);
        $h = new TemplateHelperEngine($mkCsrf(), null, $asset);
        $t->assertTrue(str_starts_with($h->asset('css/app.css'), '/assets/css/app.css?v='));
        $file->shutdown();
    });

    // trans() واگذاری به Translation (با XSS escape در موتور).
    $t->run('TemplateHelper trans به Translation واگذار می‌کند (XSS escape)', function () use ($t, $mkCsrf): void {
        $file = new FileEngine();
        $file->useRoot(sys_get_temp_dir() . '/tavaan-th-tr-' . bin2hex(random_bytes(3)));
        $file->register();
        $file->boot();
        $tr = new TranslationEngine($file);
        $tr->load('fa', ['greet' => 'سلام :name']);
        $h = new TemplateHelperEngine($mkCsrf(), null, null, $tr);
        $out = $h->trans('greet', ['name' => '<script>']);
        $t->assertTrue(str_contains($out, '&lt;script&gt;'), 'Translation باید escape کند');
        $t->assertFalse(str_contains($out, '<script>'), 'مقدار خام نباید باشد');
        $file->shutdown();
    });

    // old() repopulation.
    $t->run('TemplateHelper old مقدار قبلی یا پیش‌فرض را برمی‌گرداند', function () use ($t, $mkCsrf): void {
        $h = new TemplateHelperEngine($mkCsrf());
        $h->setOld(['name' => 'kept']);
        $t->assertSame('kept', $h->old('name'));
        $t->assertSame('default', $h->old('missing', 'default'));
    });

    // persianDigits().
    $t->run('TemplateHelper persianDigits ارقام فارسی', function () use ($t, $mkCsrf): void {
        $h = new TemplateHelperEngine($mkCsrf());
        $t->assertSame('۱۴۰۵', $h->persianDigits(1405));
    });

    // مانیفست: dependsOn شامل csrf + helper‌های واقعی (phantom view حذف).
    $t->run('TemplateHelper manifest dependsOn csrf+helpers (phantom view removed)', function () use ($t, $mkCsrf): void {
        $m = (new TemplateHelperEngine($mkCsrf()))->manifest();
        $t->assertTrue(in_array('engine.csrf', $m->dependsOn, true), 'csrf real');
        $t->assertTrue(in_array('engine.url-generator', $m->dependsOn, true), 'url-generator real');
        $t->assertTrue(in_array('engine.asset', $m->dependsOn, true), 'asset real');
        $t->assertTrue(in_array('engine.translation', $m->dependsOn, true), 'translation real');
        $t->assertFalse(in_array('engine.view', $m->dependsOn, true), 'view phantom حذف');
    });
};
