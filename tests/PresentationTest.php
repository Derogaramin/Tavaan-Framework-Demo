<?php

declare(strict_types=1);

use Tavaan\Engines\ErrorBag\ErrorBagEngine;
use Tavaan\Engines\FlashMessages\FlashMessagesEngine;
use Tavaan\Engines\FormBuilder\FormBuilderEngine;
use Tavaan\Engines\Localization\LocalizationEngine;
use Tavaan\Engines\Middleware\MiddlewareEngine;
use Tavaan\Engines\Request\RequestEngine;
use Tavaan\Engines\Response\ResponseEngine;
use Tavaan\Engines\Router\RouterEngine;
use Tavaan\Engines\TemplateCompiler\TemplateCompilerEngine;
use Tavaan\Engines\TemplateHelper\TemplateHelperEngine;
use Tavaan\Engines\Theme\ThemeEngine;
use Tavaan\Engines\Translation\TranslationEngine;
use Tavaan\Engines\UrlGenerator\UrlGeneratorEngine;
use Tavaan\Engines\Validator\ValidatorEngine;
use Tavaan\Engines\ViewComposer\ViewComposerEngine;
use Tavaan\Engines\View\ViewEngine;
use Tavaan\Kernel\Boot;
use Tavaan\Tests\TestRunner;

/**
 * تست نمایش و اعتبارسنجی — گام ۷.
 */

return static function (TestRunner $t): void {
    // ۱) اعتبارسنجی + کیسهٔ خطا
    $t->run('موتور Validator قواعد را به ErrorBag جمع می‌کند', function () use ($t): void {
        $v = new ValidatorEngine();
        $v->register();
        $v->boot();
        $bag = $v->validate(
            ['name' => 'ع', 'email' => 'بدنه', 'age' => 'xyz', 'role' => 'hacker', 'mobile' => '12345'],
            [
                'name' => ['required', 'min:2'],
                'email' => ['required', 'email'],
                'age' => ['int'],
                'role' => ['in:admin,editor,viewer'],
                'mobile' => ['persianMobile'],
                'nickname' => ['required'],
            ],
        );
        $t->assertTrue($bag->hasErrors());
        $t->assertSame(6, $bag->count());
        $t->assertTrue(count($bag->forField('name')) === 1, 'min:2 باید خطا بدهد');
        $t->assertTrue(count($bag->forField('email')) === 1);
        $t->assertTrue(count($bag->forField('age')) === 1);
        $t->assertTrue(count($bag->forField('role')) === 1);
        $t->assertTrue(count($bag->forField('mobile')) === 1);
        $t->assertTrue(count($bag->forField('nickname')) === 1, 'required غایب');

        $clean = $v->validate(['name' => 'امیرحسین', 'email' => 'a@tavaan.local'], ['name' => ['required', 'min:2'], 'email' => ['email']]);
        $t->assertFalse($clean->hasErrors());

        $t->expectException(\Tavaan\Exception\ValidationRule\RuleExecution::class, static function () use ($v): void {
            $v->validate([], ['x' => ['unknown_rule']]);
        }, 'قاعدهٔ ناشناخته باید استثنا بدهد');
        $v->shutdown();
    });

    // ۲) روتر + مولد نشانی
    $t->run('موتورهای Router و URL Generator پارامتر و نام‌گذاری دارند', function () use ($t): void {
        $router = new RouterEngine();
        $router->register();
        $router->boot();
        $gen = new UrlGeneratorEngine($router);
        $gen->register();
        $gen->boot();
        // گروه ۷a: registerRoute حذف شد — مسیرها مستقیم در Router ثبت می‌شوند.
        $router->add('GET', '/users/{id}/posts/{postId}', 'user.post');
        $router->add('POST', '/users', 'user.create');

        $match = $router->dispatch('GET', '/users/42/posts/7');
        $t->assertSame('user.post', $match['name']);
        $t->assertSame(['id' => '42', 'postId' => '7'], $match['params']);

        $url = $gen->route('user.post', ['id' => 42, 'postId' => 7]);
        $t->assertSame('/users/42/posts/7', $url);
        $t->assertSame('/users', $gen->route('user.create'));

        $t->expectException(\Tavaan\Exception\Http\NotFound::class, static function () use ($router): void {
            $router->dispatch('DELETE', '/nowhere');
        }, 'مسیر ناموجود باید ۴۰۴ بدهد');
        $t->expectException(\Tavaan\Exception\Http\MissingRouteParams::class, static function () use ($gen): void {
            $gen->route('user.post', ['id' => 1]); // postId غایب
        }, 'پارامتر ناقص باید رد شود');

        $request = RequestEngine::create('GET', '/users/42/posts/7');
        $resolved = $router->dispatch($request->method(), $request->path());
        $t->assertSame('42', $resolved['params']['id']);
        $router->shutdown();
        $gen->shutdown();
    });

    // ۳) کامپایلر قالب + نما + آهنگساز + تم
    $t->run('قالب، نما، آهنگساز نما و تم با ارث‌بری سبز هستند', function () use ($t): void {
        // گروه ۷b: TemplateCompiler اکنون FileEngine تزریق می‌کند (load با PathGuard).
        $file = new \Tavaan\Engines\File\FileEngine();
        $file->useRoot(sys_get_temp_dir() . '/tavaan-pres-' . bin2hex(random_bytes(3)));
        $file->register();
        $file->boot();
        $compiler = new TemplateCompilerEngine($file);
        $compiler->register();
        $compiler->boot();
        $rendered = $compiler->render('سلام {{ name }} — <b>{{{ raw }}}</b> — {{ user.email }}', [
            'name' => '<script>',
            'raw' => 'خام',
            'user' => ['email' => 'a@b.c'],
        ]);
        $t->assertTrue(str_contains($rendered, '&quot;&lt;script&gt;&quot;') || str_contains($rendered, '&lt;script&gt;'), 'escape الزامی');
        $t->assertTrue(str_contains($rendered, '<b>خام</b>'), 'سه‌براکت خام');
        $t->assertTrue(str_contains($rendered, 'a@b.c'), 'کلید نقطه‌دار');
        $compiler->shutdown();

        $view = new ViewEngine(new TemplateCompilerEngine($file), $file);
        $view->register();
        $view->boot();
        $view->add('home', 'خوش آمدی {{ who }}');
        $t->assertSame('خوش آمدی توان', $view->render('home', ['who' => 'توان']));
        $t->expectException(\Tavaan\Exception\Theme\ViewNotFound::class, static function () use ($view): void {
            $view->render('missing-view');
        });
        // گروه ۷b: share() دادهٔ مشترک در رندر بعدی ادغام می‌شود.
        $view->share(['who' => 'پیش‌فرض']);
        $t->assertSame('خوش آمدی کاربر', $view->render('home', ['who' => 'کاربر']), 'دادهٔ اختصاصی بر shared برتری دارد');
        $view->shutdown();

        $composer = new ViewComposerEngine();
        $composer->register();
        $composer->boot();
        $composer->composer('home', static fn (array $data): array => ['year' => 1405, 'app' => 'توان']);
        $data = $composer->compose('home', ['who' => 'کاربر']);
        $t->assertSame(1405, $data['year']);
        $t->assertSame('کاربر', $data['who'], 'دادهٔ اصلی حفظ شود');
        // گروه ۷b: رفع ادعای مردهٔ همیشه-درست (هر دو شاخه 'توان' بود) — اکنون ادعای واقعی
        // روی خروجی رندر: کامپوزر دادهٔ year/app را غنی کرده، who اصلی حفظ شده.
        $t->assertSame('توان', $data['app'], 'کامپوزر app را تزریق کند');

        $theme = new ThemeEngine($file, $view);
        $theme->register();
        $theme->boot();
        $theme->addView('default', 'layout', '<main>{{ body }}</main>');
        $theme->addView('dark', 'accent', 'سرمه‌ای');
        $theme->use('dark', 'default');
        $t->assertSame('سرمه‌ای', $theme->resolve('accent'));
        $t->assertSame('<main>{{ body }}</main>', $theme->resolve('layout'), 'ارث‌بری از default');
        $t->expectException(\Tavaan\Exception\Theme\ViewNotFound::class, static function () use ($theme): void {
            $theme->resolve('none');
        });
        $composer->shutdown();
        $theme->shutdown();
        $file->shutdown();
    });

    // ۴) دارایی + فرم + پیام گذرا + دستیار قالب
    $t->run('Asset نسخه‌دار، Form امن و Flash گذرا هستند', function () use ($t): void {
        $file = new Tavaan\Engines\File\FileEngine();
        $file->useRoot(sys_get_temp_dir() . '/tavaan-assets-' . bin2hex(random_bytes(3)));
        $file->register();
        $file->boot();
        $file->write('css/app.css', 'body{color:red}');
        $asset = new Tavaan\Engines\Asset\AssetEngine($file);
        $asset->register();
        $asset->boot();
        $url1 = $asset->url('css/app.css');
        $t->assertTrue(str_starts_with($url1, '/assets/css/app.css?v='));
        $file->write('css/app.css', 'body{color:blue}');
        $url2 = $asset->url('css/app.css');
        $t->assertTrue($url1 !== $url2, 'تغییر محتوا باید نسخه را عوض کند');
        $asset->shutdown();

        // گروه ۷b: FormBuilder اکنون CsrfEngine تزریق می‌کند (auto-CSRF + نام _csrf_token).
        $csrfSession = new \Tavaan\Engines\Session\SessionEngine(
            new \Tavaan\Engines\CacheEngine(),
            new \Tavaan\Engines\Session\SessionConfig(),
        );
        $csrfSession->start();
        $csrf = new \Tavaan\Engines\Csrf\CsrfEngine($csrfSession, new \Tavaan\Engines\Clock\ClockEngine());
        $form = new FormBuilderEngine($csrf);
        $form->register();
        $form->boot();
        // open() خودکار فیلد _csrf_token را می‌افزاید (نه _csrf قدیمی)؛ hidden دستی حذف شد.
        $html = $form->open('/users', 'POST') . $form->input('name', 'text', 'ع"<script>', 'نام') . $form->submit('ذخیره') . $form->close();
        $t->assertTrue(str_starts_with($html, '<form action="/users" method="POST">'));
        $t->assertTrue(str_contains($html, 'value="ع&quot;&lt;script&gt;"'), 'مقدار باید escape شود');
        $t->assertTrue(str_contains($html, '<input type="hidden" name="_csrf_token" value="'), 'نام فیلد CSRF صحیح _csrf_token');
        $t->assertFalse(str_contains($html, 'name="_csrf"'), 'نام قدیمی _csrf نباید باشد');
        $form->shutdown();
        $csrfSession->destroy();

        // گروه ۷a: FlashMessages اکنون session-backed است (Session واقعی تزریق می‌شود).
        $flashSession = new \Tavaan\Engines\Session\SessionEngine(
            new \Tavaan\Engines\CacheEngine(),
            new \Tavaan\Engines\Session\SessionConfig(),
        );
        $flashSession->start();
        $flash = new FlashMessagesEngine($flashSession);
        $flash->register();
        $flash->boot();
        $flash->flash('success', 'ذخیره شد');
        $flash->flash('error', 'خطا رخ داد');
        $t->assertSame(2, $flash->count());
        $taken = $flash->take();
        $t->assertSame(['ذخیره شد'], $taken['success']);
        $t->assertSame(0, $flash->count(), 'پس از take باید خالی شود');
        $flash->shutdown();
        $flashSession->destroy();

        // گروه ۷b: TemplateHelper اکنون CsrfEngine تزریق می‌کند (csrfField واقعی).
        $helperSession = new \Tavaan\Engines\Session\SessionEngine(
            new \Tavaan\Engines\CacheEngine(),
            new \Tavaan\Engines\Session\SessionConfig(),
        );
        $helperSession->start();
        $helperCsrf = new \Tavaan\Engines\Csrf\CsrfEngine($helperSession, new \Tavaan\Engines\Clock\ClockEngine());
        $helper = new TemplateHelperEngine($helperCsrf);
        $helper->register();
        $helper->boot();
        $t->assertSame('&lt;b&gt;', $helper->e('<b>'));
        $t->assertTrue(str_contains($helper->csrfField(), 'name="_csrf_token"'), 'csrfField نام _csrf_token');
        $t->assertTrue(str_contains($helper->csrfField(), 'value="'), 'csrfField توکن واقعی');
        $t->assertSame('<input type="hidden" name="_method" value="PUT">', $helper->method_field('PUT'));
        $t->assertSame('۱۴۰۵', $helper->persianDigits(1405));
        $helper->shutdown();
        $helperSession->destroy();
        $file->shutdown();
    });

    // ۵) بومی‌سازی و ترجمه
    $t->run('موتورهای Localization و Translation با RTL پیش‌فرض سبز هستند', function () use ($t): void {
        $loc = new LocalizationEngine();
        $loc->register();
        $loc->boot();
        $t->assertSame('fa', $loc->locale());
        $t->assertSame('rtl', $loc->direction());
        $loc->setLocale('en');
        $t->assertSame('ltr', $loc->direction());
        $t->expectException(\Tavaan\Exception\Configuration\ConfigInvalid::class, static function () use ($loc): void {
            $loc->setLocale('fr');
        }, 'locale نامجاز باید رد شود');
        $loc->setLocale('fa');

        // گروه ۷b: Translation اکنون FileEngine تزریق می‌کند (loadFromFile + XSS escape).
        $trFile = new \Tavaan\Engines\File\FileEngine();
        $trFile->useRoot(sys_get_temp_dir() . '/tavaan-tr-' . bin2hex(random_bytes(3)));
        $trFile->register();
        $trFile->boot();
        $tr = new TranslationEngine($trFile);
        $tr->register();
        $tr->boot();
        $tr->load('fa', ['app.title' => 'فریمورک توان', 'greet' => 'سلام :name خوش آمدی']);
        $tr->load('en', ['app.title' => 'Tavaan Framework']);
        $t->assertSame('فریمورک توان', $tr->trans('app.title'));
        $t->assertSame('Tavaan Framework', $tr->trans('app.title', 'en'));
        $t->assertSame('سلام امیر خوش آمدی', $tr->trans('greet', 'fa', ['name' => 'امیر']));
        $t->assertSame('missing.key', $tr->trans('missing.key'), 'کلید غایب = خود کلید (بدون silent crash)');
        $t->assertTrue($tr->has('app.title', 'fa'));
        // CRITICAL XSS: مقدار پارامتر باید escape شود (نه رندر خام).
        $t->assertTrue(str_contains($tr->trans('greet', 'fa', ['name' => '<script>']), '&lt;script&gt;'), 'interpolation باید escape شود');
        $t->assertFalse(str_contains($tr->trans('greet', 'fa', ['name' => '<script>']), '<script>'), 'interpolation نباید خام باشد');
        $tr->shutdown();
        $trFile->shutdown();
        $loc->shutdown();
    });

    // ۶) میان‌افزار: ترتیب قطعی خط لوله
    $t->run('موتور Middleware خط لوله را با ترتیب قطعی اجرا می‌کند', function () use ($t): void {
        $mw = new MiddlewareEngine();
        $mw->register();
        $mw->boot();
        $order = [];
        $result = $mw->pipeline(
            [
                static function ($payload, $next) use (&$order): mixed {
                    $order[] = 'a-in';

                    return 'a|' . $next($payload) . '|a-out';
                },
                static function ($payload, $next) use (&$order): mixed {
                    $order[] = 'b-in';

                    return 'b|' . $next($payload) . '|b-out';
                },
            ],
            static function ($payload) use (&$order): string {
                $order[] = 'core';

                return 'هسته:' . ($payload ?? '');
            },
            'داده',
        );
        $t->assertSame(['a-in', 'b-in', 'core'], $order, 'ورود به ترتیب تعریف');
        $t->assertSame('a|b|هسته:داده|b-out|a-out', $result);
        $mw->shutdown();
    });

    // ۷) تست یکپارچه: بوت کامل پشتهٔ نهایی (همهٔ موتورهای گام ۱ تا ۷)
    $t->run('بوت یکپارچهٔ پشتهٔ کامل MVP عمودی سبز است', function () use ($t): void {
        $stack = tavaanTestStack();
        $boot = new Boot($stack);
        $order = $boot->resolveOrder();
        $pos = array_flip($order);
        $t->assertTrue($pos['engine.router'] < $pos['engine.url-generator']);
        $t->assertTrue($pos['engine.template-compiler'] < $pos['engine.view']);
        $t->assertTrue($pos['engine.error-bag'] < $pos['engine.validator']);
        $t->assertTrue($pos['engine.view'] < $pos['engine.theme']);
        $boot->boot();
        $t->assertTrue($boot->isHealthy(), 'پشتهٔ ' . count($stack) . ' موتوری MVP عمودی باید سالم باشد');
        $boot->shutdown();

        // مانیفست‌های رسمی گام ۷
        $step7Ids = ['engine.middleware', 'engine.router', 'engine.url-generator', 'engine.view', 'engine.theme', 'engine.asset', 'engine.view-composer', 'engine.form-builder', 'engine.flash-messages', 'engine.template-compiler', 'engine.template-helper', 'engine.validator', 'engine.error-bag', 'engine.localization', 'engine.translation', 'engine.request', 'engine.response'];
        $found = 0;
        foreach (glob(__DIR__ . '/../manifests/*.json') as $candidate) {
            $m = json_decode((string) file_get_contents($candidate), true, 512, JSON_THROW_ON_ERROR);
            if (in_array($m['id'], $step7Ids, true)) {
                $found++;
                $t->assertSame([], \Tavaan\Manifest\Check::validate($m), 'مانیفست گام ۷ نامعتبر: ' . basename($candidate));
            }
        }
        $t->assertSame(count($step7Ids), $found, 'مانیفست رسمی همهٔ موتورهای گام ۷ باید موجود باشد');
    });
};
