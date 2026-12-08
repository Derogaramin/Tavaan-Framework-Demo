<?php

declare(strict_types=1);

use Tavaan\Ecosystem\Modules\BlogModule;
use Tavaan\Ecosystem\Modules\ShopModule;
use Tavaan\Ecosystem\Store;
use Tavaan\Ecosystem\Themes\OfficialTheme;
use Tavaan\Engines\IntegrationWebhook\IntegrationWebhookEngine;
use Tavaan\Engines\Deployment\DeploymentEngine;
use Tavaan\Engines\Localization\LocalizationEngine;
use Tavaan\Engines\Translation\TranslationEngine;
use Tavaan\Engines\DeprecationGuard\DeprecationGuardEngine;
use Tavaan\Engines\StaticAnalyzer\StaticAnalyzerEngine;
use Tavaan\Engines\ServerPort\ServerPortEngine;
use Tavaan\Kernel\Boot;
use Tavaan\Tests\TestRunner;

/**
 * تست گام ۱۲ — اکوسیستم.
 * DoD: میزبان CLI/سرور، Localization/Translation بومی، Integration/Webhook + Deployment قابل استقرار،
 *      دروازهٔ CI بومی پاک (Static Analyzer + Deprecation Guard روی src/).
 */

return static function (TestRunner $t): void {
    // کمک: اجرای زیرپروسه و بازگرداندن [خروجی, کد]
    $run = static function (string $cmd): array {
        $out = [];
        exec($cmd . ' 2>&1', $out, $exit);

        return [implode("\n", $out), $exit];
    };
    $tavaan = PHP_BINARY . ' ' . escapeshellarg(dirname(__DIR__) . '/bin/tavaan.php');
    $root = dirname(__DIR__);
    $srcRoot = $root . '/src';

    // ۱) بوت یکپارچهٔ پشتهٔ کامل گام ۱۲ (DoD #۱)
    $t->run('بوت یکپارچهٔ پشتهٔ کامل اکوسیستم سبز است', function () use ($t): void {
        $stack = tavaanTestStack();
        $boot = new Boot($stack);
        $boot->boot();
        $t->assertTrue($boot->isHealthy(), 'پشتهٔ ' . count($stack) . ' مؤلفه‌ای باید سالم باشد');
        $boot->shutdown();
    });

    // ۲) میزبان CLI: version (DoD #۲)
    $t->run('میزبان CLI دستور version را درست اجرا می‌کند', function () use ($t, $run, $tavaan): void {
        [$out, $exit] = $run($tavaan . ' version');
        $t->assertSame(0, $exit);
        $t->assertTrue(str_contains($out, 'Tavaan'), 'خروجی باید نام چارچوب را داشته باشد');
    });

    // ۳) میزبان CLI: engines
    $t->run('میزان CLI دستور engines شمارش موتورها را می‌دهد', function () use ($t, $run, $tavaan): void {
        [$out, $exit] = $run($tavaan . ' engines');
        $t->assertSame(0, $exit);
        $t->assertTrue(str_contains($out, 'موتورهای فعال'), 'باید شمارش موتورها را گزارش کند');
    });

    // ۴) میزبان CLI: gate (DoD دروازهٔ CI)
    $t->run('میزبان CLI دستور gate دروازهٔ CI بومی را اجرا می‌کند', function () use ($t, $run, $tavaan): void {
        [$out, $exit] = $run($tavaan . ' gate');
        $t->assertSame(0, $exit, 'دروازه باید سبز باشد (static=0, deprecation=0)');
        $t->assertTrue(str_contains($out, 'static_analyzer=0'));
        $t->assertTrue(str_contains($out, 'deprecation=0'));
    });

    // ۵) دروازهٔ CI بومی درون‌پروسه‌ای روی همهٔ src (DoD #۳/۴)
    $t->run('تحلیل ایستا و منسوخی روی src/ پاک است', function () use ($t, $srcRoot): void {
        $sa = new StaticAnalyzerEngine();
        $dg = new DeprecationGuardEngine();
        $saV = 0;
        $dgV = 0;
        // ProcessEngine فراهم‌کنندهٔ امن proc_open است (هدف موتور)؛ معاف از خود-دروازه.
        $exempt = ['Engines/process/src/ProcessEngine.php'];
        $rii = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($srcRoot, RecursiveDirectoryIterator::SKIP_DOTS));
        foreach ($rii as $f) {
            if ($f->getExtension() !== 'php') {
                continue;
            }
            $p = $f->getPathname();
            $rel = str_replace($srcRoot . '/', '', $p);
            if (in_array($rel, $exempt, true)) {
                continue;
            }
            $saV += count($sa->analyzeFile($p));
            $dgV += count($dg->scanFile($p));
        }
        $t->assertSame(0, $saV, 'تحلیل ایستا باید صفر نقض داشته باشد');
        $t->assertSame(0, $dgV, 'منسوخی باید صفر باشد');
    });

    // ۶) میزبان سرور توسعه (DoD #۲)
    $t->run('موتور Server Port دستور راه‌اندازی سرور توسعه را می‌دهد', function () use ($t): void {
        $sp = new ServerPortEngine('127.0.0.1', 8080);
        $cmd = $sp->listen(__DIR__);
        $t->assertTrue(in_array('php', $cmd, true));
        $t->assertTrue(in_array('127.0.0.1:8080', $cmd, true));
        $t->assertTrue(in_array(__DIR__, $cmd, true));
    });

    // ۷) Localization و Translation بومی (DoD #۳)
    $t->run('Localization و Translation بومی ترجمه را درست ارائه می‌کنند', function () use ($t): void {
        $loc = new LocalizationEngine();
        $loc->setLocale('fa');
        $t->assertSame('fa', $loc->locale());
        $t->assertSame('rtl', $loc->direction());
        // گروه ۷b: Translation اکنون FileEngine تزریق می‌کند (loadFromFile + XSS escape).
        $tr = new TranslationEngine(new \Tavaan\Engines\File\FileEngine());
        $tr->load('fa', ['welcome' => 'خوش آمدید']);
        $tr->load('en', ['welcome' => 'Welcome']);
        $t->assertTrue($tr->has('welcome', 'fa'));
        $t->assertSame('خوش آمدید', $tr->trans('welcome', 'fa'));
        $t->assertSame('Welcome', $tr->trans('welcome', 'en'));
    });

    // ۸) Integration/Webhook و Deployment قابل استقرار (DoD #۴)
    $t->run('Webhook و Deployment قابل استقرار هستند', function () use ($t): void {
        $secret = new \Tavaan\Engines\Secret\SecretEngine();
        $secret->set('webhook.signing_key', 'tavaan-secret');
        $w = new IntegrationWebhookEngine(null, new \Tavaan\Engines\Hashing\HashingEngine(), $secret);
        $sig = $w->sign('{"event":"deploy"}');
        $t->assertTrue($w->verify('{"event":"deploy"}', $sig));
        $dep = new DeploymentEngine();
        $ok = true;
        $dep->step('smoke', static function () use (&$ok): void { $ok = $ok && true; });
        $dep->step('migration', static function (): void {});
        $failed = $dep->runGate();
        $t->assertSame([], $failed, 'دروازهٔ استقرار باید سبز باشد');
        $t->assertTrue($ok);
    });

    // ۹) دارایی‌های اکوسیستم: Store + ماژول‌ها + تم رسمی
    $t->run('Tavaan-Store ماژول‌های Blog/Shop را ثبت و بوت می‌کند و تم رسمی رندر می‌دهد', function () use ($t): void {
        $store = new Store();
        $store->register(new BlogModule());
        $store->register(new ShopModule());
        $t->assertSame(2, $store->count());
        $t->assertTrue($store->has('blog'));
        $store->bootAll();
        $t->assertTrue($store->get('blog')->isBooted());
        $t->assertTrue($store->get('shop')->isBooted());
        $event = $store->get('blog')->postPublished(1, 'سلام دنیا');
        $t->assertSame('blog.post.published', $event['type']);
        $theme = new OfficialTheme();
        $t->assertSame('tavaan-official', $theme->name());
        $t->assertSame('سلام امیر', $theme->render('سلام {{name}}', ['name' => 'امیر']));
    });

    // ۱۰) یکپارچه‌سازی ماژول با موتور رویداد دامنه
    $t->run('ماژول Shop رخداد دامنه را در Domain Event ثبت می‌کند', function () use ($t): void {
        $de = new Tavaan\Engines\DomainEvent\DomainEventEngine();
        $shop = new ShopModule();
        $shop->boot();
        $e = $shop->orderPlaced(1001, 500000);
        $de->record($e['type'], $e['payload']);
        $t->assertSame(1, $de->count());
        $t->assertSame('shop.order.placed', $de->all()[0]['type']);
    });
};
