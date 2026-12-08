<?php

declare(strict_types=1);

use Tavaan\Engines\File\FileEngine;
use Tavaan\Engines\Translation\TranslationEngine;
use Tavaan\Engines\Translation\TranslationEngineFactory;
use Tavaan\Exception\Configuration\ConfigInvalid;
use Tavaan\Exception\Infrastructure\PathTraversal;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور Translation (موتور ۹۶، گروه ۷b).
 *
 * CRITICAL: interpolation مقدار پارامتر را با htmlspecialchars escape می‌کند (رفع XSS).
 * HIGH: loadFromFile با PathGuard (رد تزریق مسیر) + transChoice جمع‌بندی + dot-notation.
 */
return static function (TestRunner $t): void {
    $mkFile = function (): FileEngine {
        $f = new FileEngine();
        $f->useRoot(sys_get_temp_dir() . '/tavaan-tr-' . bin2hex(random_bytes(3)));
        $f->register();
        $f->boot();

        return $f;
    };
    $mkTr = function () use ($mkFile): array {
        $f = $mkFile();
        $tr = new TranslationEngine($f);
        $tr->register();
        $tr->boot();

        return [$tr, $f];
    };

    // متادیفکت: کارخانه با تزریق FileEngine بدون TypeError سازنده می‌سازد.
    $t->run('Translation factory با FileEngine بدون TypeError سازنده می‌سازد', function () use ($t, $mkFile): void {
        $e = TranslationEngineFactory::create($mkFile());
        $t->assertInstanceOf(TranslationEngine::class, $e);
        $t->assertSame('engine.translation', $e->manifest()->id);
    });

    // CRITICAL XSS: مقدار پارامتر باید escape شود.
    $t->run('Translation interpolation مقدار پارامتر را escape می‌کند (XSS)', function () use ($t, $mkTr): void {
        [$tr] = $mkTr();
        $tr->load('fa', ['greet' => 'سلام :name خوش آمدی']);
        $out = $tr->trans('greet', 'fa', ['name' => '<script>alert(1)</script>']);
        $t->assertTrue(str_contains($out, '&lt;script&gt;'), 'مقدار باید escape شود');
        $t->assertFalse(str_contains($out, '<script>'), 'مقدار خام نباید باشد');
        $t->assertSame('سلام &lt;script&gt;alert(1)&lt;/script&gt; خوش آمدی', $out);
    });

    // $raw=true برای پارامترهای مورداعتماد (HTML عمدی) فرار از escape.
    $t->run('Translation $raw=true از escape فرار می‌کند (پارامتر مورداعتماد)', function () use ($t, $mkTr): void {
        [$tr] = $mkTr();
        $tr->load('fa', ['html' => 'محتوا :body']);
        $out = $tr->trans('html', 'fa', ['body' => '<b>bold</b>'], true);
        $t->assertSame('محتوا <b>bold</b>', $out, 'raw نباید escape کند');
    });

    // کلید غایب = خود کلید (بدون silent crash).
    $t->run('Translation کلید غایب خود کلید را برمی‌گرداند', function () use ($t, $mkTr): void {
        [$tr] = $mkTr();
        $t->assertSame('missing.key', $tr->trans('missing.key'));
        $t->assertFalse($tr->has('missing.key', 'fa'));
    });

    // has برای کلید موجود + کلید تخت با نقطه.
    $t->run('Translation has کلید موجود را تأیید می‌کند', function () use ($t, $mkTr): void {
        [$tr] = $mkTr();
        $tr->load('fa', ['app.title' => 'فریمورک توان']);
        $t->assertTrue($tr->has('app.title', 'fa'));
        $t->assertSame('فریمورک توان', $tr->trans('app.title'));
    });

    // dot-notation برای آرایهٔ تودرتو.
    $t->run('Translation dot-notation کلید تودرتو را حل می‌کند', function () use ($t, $mkTr): void {
        [$tr] = $mkTr();
        $tr->load('fa', ['app' => ['title' => 'فریمورک توان', 'sub' => ['x' => 'عمیق']]]);
        $t->assertSame('فریمورک توان', $tr->trans('app.title'));
        $t->assertSame('عمیق', $tr->trans('app.sub.x'));
        $t->assertTrue($tr->has('app.title', 'fa'));
    });

    // transChoice: count==1 → مفرد، count==5 → جمع (Persian convention).
    $t->run('Translation transChoice جمع‌بندی (Persian: 1=مفرد، 5=جمع)', function () use ($t, $mkTr): void {
        [$tr] = $mkTr();
        $tr->load('fa', [
            'apples.one' => ':count سیب',
            'apples.other' => ':count سیب',
        ]);
        $t->assertSame('1 سیب', $tr->transChoice('apples', 1));
        $t->assertSame('5 سیب', $tr->transChoice('apples', 5));
    });

    // transChoice بازگشت به کلید تخت با :count هنگام غیبت variant.
    $t->run('Translation transChoice بازگشت به کلید تخت با :count', function () use ($t, $mkTr): void {
        [$tr] = $mkTr();
        $tr->load('fa', ['items' => ':count مورد']);
        $t->assertSame('1 مورد', $tr->transChoice('items', 1));
        $t->assertSame('9 مورد', $tr->transChoice('items', 9));
    });

    // loadFromFile: بارگذاری فایل PHP-array تودرتو از دیسک.
    $t->run('Translation loadFromFile آرایهٔ تودرتو را از دیسک بار می‌کند', function () use ($t, $mkTr): void {
        [$tr, $f] = $mkTr();
        $f->write('fa/messages.php', '<?php return ["app" => ["title" => "فریمورک توان", "greet" => "سلام"]];');
        $tr->loadFromFile('fa', 'fa/messages.php');
        $t->assertSame('فریمورک توان', $tr->trans('app.title'));
        $t->assertSame('سلام', $tr->trans('app.greet'));
        $t->assertTrue($tr->has('app.title', 'fa'));
    });

    // loadFromFile: تزریق مسیر `..` → PathTraversal (PathGuard).
    $t->run('Translation loadFromFile تزریق مسیر را با PathTraversal رد می‌کند', function () use ($t, $mkTr): void {
        [$tr] = $mkTr();
        $t->expectException(PathTraversal::class, static function () use ($tr): void {
            $tr->loadFromFile('fa', '../../etc/passwd');
        }, 'تزریق مسیر باید رد شود');
    });

    // loadFromFile: قالب غیر `return [...]` → ConfigInvalid.
    $t->run('Translation loadFromFile قالب نامعتبر ConfigInvalid پرتاب می‌کند', function () use ($t, $mkTr): void {
        [$tr, $f] = $mkTr();
        $f->write('bad.php', '<?php echo "not an array";');
        $t->expectException(ConfigInvalid::class, static function () use ($tr, $f): void {
            $tr->loadFromFile('fa', 'bad.php');
        }, 'قالب غیر return باید رد شود');
    });

    // مانیفست: dependsOn = ['engine.file'] (real DI).
    $t->run('Translation manifest dependsOn engine.file (real DI)', function () use ($t, $mkFile): void {
        $e = TranslationEngineFactory::create($mkFile());
        $m = $e->manifest();
        $t->assertSame(['engine.file'], $m->dependsOn);
        $t->assertSame('engine.translation', $m->id);
        $t->assertSame('ترجمه', $m->persianName);
    });
};
