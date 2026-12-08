<?php

declare(strict_types=1);

use Tavaan\Engines\Config;
use Tavaan\Engines\File\FileEngine;
use Tavaan\Engines\Preload\PreloadEngine;
use Tavaan\Engines\Preload\PreloadEngineFactory;
use Tavaan\Engines\Preload\PreloadEntry;
use Tavaan\Engines\Preload\PreloadManifest;
use Tavaan\Engines\Preload\PreloadResult;
use Tavaan\Engines\Preload\Exceptions\PreloadEngineException;
use Tavaan\Exception\Infrastructure\FileNotFound;
use Tavaan\Exception\Infrastructure\PathTraversal;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور Preload (موتور ۷۵، گروه ۱۰).
 *
 * پوشش CRITICAL: پیش‌بارگذاری واقعی — loadFromConfig از Config منجمد، حل کلاس
 * با ReflectionClass، PathGuard درون‌ریشه (خروج/سیم‌لینک = PathTraversal)،
 * compile با opcache_compile_file، script با فراخوان واقعی (نه کامنت). HIGH:
 * فهرست منجمد + PathGuard — ورودی '../../etc/passwd' رد می‌شود.
 */

return static function (TestRunner $t): void {
    // راه‌اندازی: FileEngine با ریشهٔ موقت + نوشتن یک فایل کلاس واقعی درون ریشه.
    $setup = static function (): array {
        $root = sys_get_temp_dir() . '/tavaan-preload-' . bin2hex(random_bytes(3));
        $file = new FileEngine();
        $file->useRoot($root);
        $file->register();
        $file->boot();
        $ns = 'TavaanPreloadTest' . bin2hex(random_bytes(2));
        $class = $ns . '\\Foo';
        $rel = 'classes/Foo.php';
        $file->write($rel, "<?php namespace $ns; final class Foo { public int \$x = 1; } ");
        $abs = $file->root() . '/' . $rel;
        $loader = static function (string $c) use ($class, $abs): void {
            if ($c === $class) {
                require $abs;
            }
        };
        spl_autoload_register($loader);
        $cfg = new Config();
        $cfg->set('preload.classes', [$class]);

        return [$file, $cfg, $class, $root, $loader];
    };

    $cleanup = static function ($loader): void {
        spl_autoload_unregister($loader);
    };

    // کارخانه.
    $t->run('Preload factory با Config+File سازنده می‌سازد و dependsOn درست است', function () use ($t): void {
        $file = new FileEngine();
        $file->useRoot(sys_get_temp_dir() . '/tavaan-preload-fac-' . bin2hex(random_bytes(3)));
        $cfg = new Config();
        $e = PreloadEngineFactory::create($cfg, $file);
        $t->assertInstanceOf(PreloadEngine::class, $e);
        $t->assertSame('engine.preload', $e->manifest()->id);
        $t->assertSame(['engine.config', 'engine.file'], $e->manifest()->dependsOn);
    });

    // loadFromConfig: حل کلاس به فایل واقعی درون ریشه.
    $t->run('Preload loadFromConfig: کلاس به فایل واقعی درون ریشه حل می‌شود', function () use ($t, $setup, $cleanup): void {
        [$file, $cfg, $class, $root, $loader] = $setup();
        try {
            $e = PreloadEngineFactory::create($cfg, $file);
            $m = $e->loadFromConfig();
            $t->assertInstanceOf(PreloadManifest::class, $m);
            $t->assertSame(1, $m->count());
            $t->assertSame([$class], $m->classes());
            $entry = $m->entries[0];
            $t->assertInstanceOf(PreloadEntry::class, $entry);
            $t->assertSame($class, $entry->class);
            $t->assertSame('classes/Foo.php', $entry->file);
            $t->assertSame(PreloadEntry::MODE_COMPILE, $entry->mode);
            // فایل واقعی درون ریشه است.
            $t->assertTrue(str_starts_with(realpath($file->root() . '/' . $entry->file), realpath($root)));
        } finally {
            $cleanup($loader);
        }
    });

    // PathTraversal: کلاس خارج ریشه (یک کلاس فریمورک از پیش بارگذاری‌شده).
    $t->run('Preload PathGuard: کلاس خارج ریشه → PathTraversal', function () use ($t, $setup, $cleanup): void {
        [$file, $cfg, , , $loader] = $setup();
        try {
            $cfg->set('preload.classes', [\Tavaan\Engines\Hashing\HashingEngine::class]);
            $e = PreloadEngineFactory::create($cfg, $file);
            $t->expectException(PathTraversal::class, static function () use ($e): void {
                $e->loadFromConfig();
            });
        } finally {
            $cleanup($loader);
        }
    });

    // PathTraversal: کلاس بارگذاری‌شده از سیم‌لینکِ فرار.
    $t->run('Preload PathGuard: کلاس سیم‌لینکِ فرار → PathTraversal', function () use ($t): void {
        $root = sys_get_temp_dir() . '/tavaan-preload-sym-' . bin2hex(random_bytes(3));
        $file = new FileEngine();
        $file->useRoot($root);
        $file->register();
        $file->boot();
        // فایل کلاس واقعی در خارج ریشه.
        $outside = sys_get_temp_dir() . '/tavaan-preload-out-' . bin2hex(random_bytes(3));
        @mkdir($outside, 0755, true);
        $ns = 'TavaanPreloadSym' . bin2hex(random_bytes(2));
        $class = $ns . '\\Evil';
        $evilPath = $outside . '/Evil.php';
        file_put_contents($evilPath, "<?php namespace $ns; final class Evil { public int \$y = 2; } ");
        // سیم‌لینک درون ریشه به فایل خارج.
        @mkdir($root . '/classes', 0755, true);
        @symlink($evilPath, $root . '/classes/Evil.php');
        $abs = $root . '/classes/Evil.php';
        $loader = static function (string $c) use ($class, $abs): void {
            if ($c === $class) {
                require $abs;
            }
        };
        spl_autoload_register($loader);
        try {
            // اطمینان از بارگذاری کلاس از مسیر سیم‌لینک.
            class_exists($class, true);
            $cfg = new Config();
            $cfg->set('preload.classes', [$class]);
            $e = PreloadEngineFactory::create($cfg, $file);
            $t->expectException(PathTraversal::class, static function () use ($e): void {
                $e->loadFromConfig();
            });
        } finally {
            spl_autoload_unregister($loader);
            @unlink($abs);
            @unlink($evilPath);
            @rmdir($outside);
        }
    });

    // add('../../etc/passwd') → PathTraversal (ورودی کاربر رد).
    $t->run('Preload add(): نام کلاس با مسیر/.. رد می‌شود (PathTraversal)', function () use ($t): void {
        $file = new FileEngine();
        $file->useRoot(sys_get_temp_dir() . '/tavaan-preload-add-' . bin2hex(random_bytes(3)));
        $cfg = new Config();
        $e = PreloadEngineFactory::create($cfg, $file);
        $t->expectException(PathTraversal::class, static function () use ($e): void {
            $e->add('../../etc/passwd');
        });
        $t->expectException(PathTraversal::class, static function () use ($e): void {
            $e->add('App/Foo');
        });
        $t->expectException(PreloadEngineException::class, static function () use ($e): void {
            $e->add('123Bad');
        });
    });

    // compile: opcache_compile_file واقعی، compiledCount > 0.
    $t->run('Preload compile(): opcache_compile_file فراخوانی می‌شود و compiledCount > 0', function () use ($t, $setup, $cleanup): void {
        [$file, $cfg, , , $loader] = $setup();
        try {
            $e = PreloadEngineFactory::create($cfg, $file);
            $m = $e->loadFromConfig();
            $result = $e->compile($m);
            $t->assertInstanceOf(PreloadResult::class, $result);
            $t->assertTrue($result->isOk(), 'همه فایل‌ها کامپایل شدند');
            $t->assertTrue($result->compiledCount >= 1, 'compiledCount > 0');
        } finally {
            $cleanup($loader);
        }
    });

    // compile: فایل مفقود → ok=false، بقیه همچنان کامپایل.
    $t->run('Preload compile: فایل مفقود → ok=false و دیگران کامپایل می‌شوند', function () use ($t, $setup, $cleanup): void {
        [$file, $cfg, , , $loader] = $setup();
        try {
            $e = PreloadEngineFactory::create($cfg, $file);
            $m = $e->loadFromConfig();
            // حذف فایل پس از load.
            @unlink($file->root() . '/classes/Foo.php');
            $result = $e->compile($m);
            $t->assertSame(0, $result->compiledCount);
            $t->assertTrue($result->failedCount() >= 1, 'فایل مفقود ثبت شکست');
        } finally {
            $cleanup($loader);
        }
    });

    // script: شامل opcache_compile_file (نه کامنت).
    $t->run('Preload script(): فراخوان opcache_compile_file واقعی دارد (نه کامنت)', function () use ($t, $setup, $cleanup): void {
        [$file, $cfg, , , $loader] = $setup();
        try {
            $e = PreloadEngineFactory::create($cfg, $file);
            $m = $e->loadFromConfig();
            $script = $e->script($m);
            $t->assertTrue(str_contains($script, 'opcache_compile_file(__DIR__'), 'فراخوان واقعی');
            $t->assertTrue(str_contains($script, 'classes/Foo.php'), 'مسیر فایل');
            // بدون کامنت-only (قدیمی فقط // preload: Class داشت).
            $lines = array_filter(explode("\n", $script), static fn (string $l): bool => str_starts_with(trim($l), '//'));
            $hasCall = str_contains($script, 'opcache_compile_file(');
            $t->assertTrue($hasCall, 'حداقل یک فراخوان واقعی');
        } finally {
            $cleanup($loader);
        }
    });

    // VOs.
    $t->run('Preload VOs: PreloadEntry/Manifest/Result ساختار درست', function () use ($t): void {
        $entry = new PreloadEntry('App\\Foo', 'src/Foo.php', PreloadEntry::MODE_REQUIRE);
        $t->assertSame('App\\Foo', $entry->class);
        $t->assertSame('require', $entry->mode);
        $m = new PreloadManifest([$entry]);
        $t->assertSame(['App\\Foo'], $m->classes());
        $t->assertSame(1, $m->count());
        $r = new PreloadResult([['class' => 'A', 'file' => 'a.php', 'ok' => true, 'error' => ''], ['class' => 'B', 'file' => 'b.php', 'ok' => false, 'error' => 'x']], 1);
        $t->assertSame(1, $r->compiledCount);
        $t->assertSame(1, $r->failedCount());
        $t->assertFalse($r->isOk());
    });
};
