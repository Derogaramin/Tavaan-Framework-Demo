<?php

declare(strict_types=1);

use Tavaan\Engines\Asset\AssetConfig;
use Tavaan\Engines\Asset\AssetEngine;
use Tavaan\Engines\Asset\AssetEngineFactory;
use Tavaan\Engines\File\FileEngine;
use Tavaan\Exception\Infrastructure\PathTraversal;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور Asset (موتور ۴۴، گروه ۷a).
 *
 * MEDIUM: assertSafeRelative قطعه‌های '..' را رد می‌کند (تزریق مسیر URL) + rawurlencode.
 * MEDIUM: stream-hash (md5_file) — هش برای محتوای تغییرنکرده پایدار، تغییر محتوا → هش جدید.
 * فایل مفقود → مهر زمانی (نه 'dev' پایدار). cdn() نشانی مطلق.
 */
return static function (TestRunner $t): void {
    $mk = function (): array {
        $file = new FileEngine();
        $root = sys_get_temp_dir() . '/tavaan-asset-' . bin2hex(random_bytes(3));
        $file->useRoot($root);
        $file->register();
        $file->boot();

        return [$file, new AssetEngine($file)];
    };

    // متادیفکت: کارخانه با تزریق File + AssetConfig بدون TypeError سازنده می‌سازد.
    $t->run('Asset factory با File+AssetConfig بدون TypeError سازنده می‌سازد', function () use ($t): void {
        $file = new FileEngine();
        $e = AssetEngineFactory::create($file, new AssetConfig());
        $t->assertInstanceOf(AssetEngine::class, $e);
        $t->assertSame('engine.asset', $e->manifest()->id);
    });

    // قطعهٔ '..' رد می‌شود (تزریق مسیر).
    $t->run('Asset قطعهٔ .. رد می‌شود (تزریق مسیر URL)', function () use ($t, $mk): void {
        [, $asset] = $mk();
        $t->expectException(PathTraversal::class, static function () use ($asset): void {
            $asset->url('../secret.txt');
        }, '.. باید رد شود');
        $t->expectException(PathTraversal::class, static function () use ($asset): void {
            $asset->url('css/../../etc/passwd');
        }, 'وسط مسیر .. باید رد شود');
    });

    // فاصله/یونیکد در نام فایل رمزگذاری می‌شود.
    $t->run('Asset فاصله/یونیکد در نام فایل رمزگذاری می‌شود', function () use ($t, $mk): void {
        [, $asset] = $mk();
        $url = $asset->url('css/my file.css');
        $t->assertTrue(str_contains($url, '/assets/css/my%20file.css?v='), 'فاصله باید %20 شود: ' . $url);
    });

    // هش برای محتوای تغییرنکرده پایدار؛ تغییر محتوا → هش جدید.
    $t->run('Asset هش پایدار + تغییر محتوا هش را عوض می‌کند', function () use ($t, $mk): void {
        [$file, $asset] = $mk();
        $file->write('js/app.js', 'var x=1');
        $h1 = $asset->version('js/app.js');
        $h2 = $asset->version('js/app.js');
        $t->assertSame($h1, $h2, 'هش باید پایدار باشد');
        $file->write('js/app.js', 'var y=2');
        $h3 = $asset->version('js/app.js');
        $t->assertTrue($h1 !== $h3, 'تغییر محتوا باید هش را عوض کند');
    });

    // فایل مفقود → مهر زمانی (نه 'dev' پایدار).
    $t->run('Asset فایل مفقود مهر زمانی می‌دهد (نه dev پایدار)', function () use ($t, $mk): void {
        [, $asset] = $mk();
        $v = $asset->version('missing.css');
        $t->assertTrue($v !== 'dev', 'نباید dev باشد');
        $t->assertTrue(ctype_digit($v), 'باید عدد (مهر زمانی) باشد: ' . $v);
    });

    // cdn() نشانی مطلق اگر cdnBase پیکربندی شده.
    $t->run('Asset cdn نشانی مطلق اگر cdnBase پیکربندی شده', function () use ($t): void {
        $file = new FileEngine();
        $file->useRoot(sys_get_temp_dir() . '/tavaan-asset-cdn-' . bin2hex(random_bytes(3)));
        $file->register();
        $file->boot();
        $file->write('img/logo.png', 'png-bytes');
        $asset = new AssetEngine($file, new AssetConfig(cdnBase: 'https://cdn.example'));
        $url = $asset->cdn('img/logo.png');
        $t->assertTrue(str_starts_with($url, 'https://cdn.example/img/logo.png?v='), 'باید مطلق باشد: ' . $url);
        // بدون cdnBase → نسبی.
        $asset2 = new AssetEngine($file);
        $t->assertTrue(str_starts_with($asset2->cdn('img/logo.png'), '/assets/img/logo.png?v='));
        $file->shutdown();
    });

    // path() مسیر امن سیستم‌فایل برمی‌گرداند + large file بدون OOM.
    $t->run('Asset path مسیر امن + هش فایل بزرگ بدون OOM', function () use ($t, $mk): void {
        [$file, $asset] = $mk();
        $file->write('big.bin', str_repeat('x', 500000));
        $path = $asset->path('big.bin');
        $t->assertTrue(is_file($path), 'path باید فایل موجود باشد');
        $h = $asset->version('big.bin');
        $t->assertSame(substr(md5(str_repeat('x', 500000)), 0, 8), $h, 'هش فایل بزرگ صحیح است (stream-hash)');
    });
};
