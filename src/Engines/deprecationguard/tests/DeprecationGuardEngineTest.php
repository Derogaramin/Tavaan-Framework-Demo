<?php

declare(strict_types=1);

use Tavaan\Exception\Infrastructure\PathTraversal;
use Tavaan\Engines\DeprecationGuard\Deprecation;
use Tavaan\Engines\DeprecationGuard\DeprecationGuardEngine;
use Tavaan\Engines\DeprecationGuard\DeprecationGuardEngineFactory;
use Tavaan\Engines\File\FileEngine;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور Deprecation Guard (موتور ۹۱، گروه ۹).
 *
 * پوشش: builtin (mysql_connect → flagged با جایگزین PDO)؛ @deprecated annotation
 * (`/** @deprecated *\/` → flagged)؛ بدون false-positive (`'use mysql_connect
 * instead'` در رشته → پرچم‌نخورده)؛ PathGuard؛ version-aware (fn با deprecatedIn
 * آینده → پرچم‌نخورده)؛ کارخانه.
 */

return static function (TestRunner $t): void {
    // کارخانه + dependsOn file.
    $t->run('DeprecationGuard factory + dependsOn file', function () use ($t): void {
        $e = DeprecationGuardEngineFactory::create();
        $t->assertInstanceOf(DeprecationGuardEngine::class, $e);
        $t->assertSame('engine.deprecation-guard', $e->manifest()->id);
        $t->assertSame(['engine.file'], $e->manifest()->dependsOn);
    });

    // builtin: mysql_connect → flagged با جایگزین PDO.
    $t->run('DeprecationGuard builtin: mysql_connect/create_function → flagged با جایگزین', function () use ($t): void {
        $dg = new DeprecationGuardEngine();
        $src = '<?php mysql_connect("h","u","p"); create_function("", "");';
        $deps = $dg->deprecations($src);
        $byFn = [];
        foreach ($deps as $d) {
            $byFn[$d->fn] = $d;
        }
        $t->assertTrue(isset($byFn['mysql_connect']), 'mysql_connect باید یافت شود');
        $t->assertSame('use PDO', $byFn['mysql_connect']->alternative);
        $t->assertSame('builtin', $byFn['mysql_connect']->source);
        $t->assertTrue(isset($byFn['create_function']));
        // backward-compat: scan() رشته‌ها.
        $t->assertTrue(count($dg->scan($src)) >= 2);
    });

    // @deprecated annotation.
    $t->run('DeprecationGuard @deprecated annotation → flagged', function () use ($t): void {
        $dg = new DeprecationGuardEngine();
        $src = '<?php
/**
 * @deprecated use newMethod()
 * @see newMethod
 */
function oldMethod() {}';
        $deps = $dg->deprecations($src);
        $found = null;
        foreach ($deps as $d) {
            if ($d->source === 'annotation') {
                $found = $d;
            }
        }
        $t->assertInstanceOf(Deprecation::class, $found, '@deprecated باید شناسایی شود');
        $t->assertSame('oldMethod', $found->fn);
        $t->assertSame('newMethod', $found->alternative);
    });

    // بدون false-positive: 'use mysql_connect instead' در رشته → پرچم‌نخورده.
    $t->run('DeprecationGuard no false-positive: منسوخی در رشته پرچم نمی‌خورد', function () use ($t): void {
        $dg = new DeprecationGuardEngine();
        $src = '<?php $note = "use mysql_connect instead"; $pdo = new PDO("sqlite::memory:");';
        $t->assertSame([], $dg->scan($src), 'منسوخی درون رشته نباید پرچم بخورد');
    });

    // PathGuard.
    $t->run('DeprecationGuard PathGuard: ../../etc/passwd → PathTraversal', function () use ($t): void {
        $file = new FileEngine();
        $file->useRoot(sys_get_temp_dir() . '/tavaan-dg-' . bin2hex(random_bytes(3)));
        $dg = new DeprecationGuardEngine($file);
        $t->expectException(PathTraversal::class, static function () use ($dg): void {
            $dg->scanFile('../../etc/passwd');
        });
    });

    // version-aware: fn با deprecatedIn آینده → پرچم‌نخورده.
    $t->run('DeprecationGuard version-aware: fn با deprecatedIn آینده → پرچم‌نخورده', function () use ($t): void {
        $dg = new DeprecationGuardEngine();
        $dg->add('future_fn', 'use new', '99.0'); // آینده → هنوز منسوخ نیست
        $dg->add('past_fn', 'use newer', '5.0'); // گذشته → منسوخ است
        $src = '<?php future_fn(); past_fn();';
        $deps = $dg->deprecations($src);
        $fns = array_map(static fn (Deprecation $d): string => $d->fn, $deps);
        $t->assertFalse(in_array('future_fn', $fns, true), 'future_fn نباید پرچم بخورد (نسخهٔ آینده)');
        $t->assertTrue(in_array('past_fn', $fns, true), 'past_fn باید پرچم بخورد (نسخهٔ گذشته)');
    });

    // کد پاک → بدون منسوخی.
    $t->run('DeprecationGuard clean code → بدون منسوخی', function () use ($t): void {
        $dg = new DeprecationGuardEngine();
        $t->assertSame([], $dg->scan('<?php $pdo = new PDO("sqlite::memory:");'));
    });
};
