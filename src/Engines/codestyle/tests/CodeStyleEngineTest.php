<?php

declare(strict_types=1);

use Tavaan\Exception\Infrastructure\PathTraversal;
use Tavaan\Engines\CodeStyle\CodeStyleEngine;
use Tavaan\Engines\CodeStyle\CodeStyleEngineFactory;
use Tavaan\Engines\CodeStyle\Issue;
use Tavaan\Engines\File\FileEngine;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور Code Style (موتور ۹۰، گروه ۹).
 *
 * پوشش: طول خط (۱۲۱-بایت ASCII پرچم، ۶۵-کاراکتر فارسی پرچم‌نخورده — mb_strlen)؛
 * نام‌گذاری (class foo_bar پرچم، function MyMethod پرچم)؛ `//` در رشته به‌عنوان
 * کامنت تلقی نمی‌شود (token-based)؛ PathGuard؛ declare(strict_types=1) برای
 * فایل‌های کلاس‌دار؛ کارخانه.
 */

return static function (TestRunner $t): void {
    // کارخانه + dependsOn file.
    $t->run('CodeStyle factory + dependsOn file', function () use ($t): void {
        $e = CodeStyleEngineFactory::create();
        $t->assertInstanceOf(CodeStyleEngine::class, $e);
        $t->assertSame('engine.code-style', $e->manifest()->id);
        $t->assertSame(['engine.file'], $e->manifest()->dependsOn);
    });

    // طول خط: ۱۲۱-بایت ASCII پرچم، ۶۵-کاراکتر فارسی پرچم‌نخورده (mb_strlen).
    $t->run('CodeStyle line length: ۱۲۱+ ASCII پرچم، ۶۵ کاراکتر فارسی پرچم‌نخورده (mb_strlen)', function () use ($t): void {
        $cs = new CodeStyleEngine();
        $asciiLong = '<?php $x = "' . str_repeat('a', 130) . '";'; // mb_strlen > 120 → پرچم
        $issues = $cs->check($asciiLong);
        $t->assertTrue(count($issues) >= 1, 'خط ASCII بلند باید پرچم بخورد');
        // ۶۵ کاراکتر فارسی = ۱۳۰ بایت → strlen > 120 (پرچم با strlen) ولی mb_strlen=65 ≤ 120 → پرچم‌نخورده.
        $persian = str_repeat('ا', 65); // ۶۵ کاراکتر فارسی
        $persianLine = '<?php // ' . $persian;
        $persianIssues = $cs->check($persianLine);
        $hasLineLength = false;
        foreach ($persianIssues as $msg) {
            if (str_contains($msg, 'طول >')) {
                $hasLineLength = true;
            }
        }
        $t->assertFalse($hasLineLength, 'خط فارسی ۶۵-کاراکتری نباید به‌خاطر طول پرچم بخورد (mb_strlen)');
    });

    // نام‌گذاری: class foo_bar پرچم، function MyMethod پرچم.
    $t->run('CodeStyle naming: class foo_bar و function MyMethod پرچم', function () use ($t): void {
        $cs = new CodeStyleEngine();
        $src = '<?php declare(strict_types=1); class foo_bar { public function MyMethod() {} }';
        $issues = $cs->issues($src);
        $rules = array_map(static fn (Issue $i): string => $i->rule, $issues);
        $t->assertTrue(in_array('class_naming', $rules, true), 'class foo_bar باید پرچم بخورد');
        $t->assertTrue(in_array('method_naming', $rules, true), 'MyMethod باید پرچم بخورد');
    });

    // `//` در رشته به‌عنوان کامنت تلقی نمی‌شود (token-based).
    $t->run('CodeStyle token-based: // در رشته کامنت تلقی نمی‌شود', function () use ($t): void {
        $cs = new CodeStyleEngine();
        // 'http://x' درون رشته — // نباید خط را به کامنت تبدیل کند.
        $src = "<?php \$u = 'http://x';\n";
        $t->assertSame([], $cs->check($src), 'خط با // در رشته باید پاک باشد');
    });

    // declare(strict_types=1) برای فایل‌های کلاس‌دار.
    $t->run('CodeStyle declare(strict_types=1) برای فایل کلاس‌دار مفقود → پرچم', function () use ($t): void {
        $cs = new CodeStyleEngine();
        $src = '<?php class Foo { public function bar() {} }';
        $issues = $cs->issues($src);
        $rules = array_map(static fn (Issue $i): string => $i->rule, $issues);
        $t->assertTrue(in_array('declare_strict_types', $rules, true), 'declare مفقود باید پرچم بخورد');
        // با declare → نه پرچم.
        $withDeclare = '<?php declare(strict_types=1); class Foo { public function bar() {} }';
        $rules2 = array_map(static fn (Issue $i): string => $i->rule, $cs->issues($withDeclare));
        $t->assertFalse(in_array('declare_strict_types', $rules2, true), 'با declare نباید پرچم بخورد');
    });

    // PathGuard: ../../etc/passwd → PathTraversal.
    $t->run('CodeStyle PathGuard: ../../etc/passwd → PathTraversal', function () use ($t): void {
        $file = new FileEngine();
        $file->useRoot(sys_get_temp_dir() . '/tavaan-cs-' . bin2hex(random_bytes(3)));
        $cs = new CodeStyleEngine($file);
        $t->expectException(PathTraversal::class, static function () use ($cs): void {
            $cs->checkFile('../../etc/passwd');
        });
    });

    // backward-compat: tab + خط بلند.
    $t->run('CodeStyle backward-compat: خط بلند و tab پرچم', function () use ($t): void {
        $cs = new CodeStyleEngine();
        $long = str_repeat('a', 130);
        $issues = $cs->check("<?php \$x = \"{$long}\";\n\t\$y = 1;");
        $t->assertTrue(count($issues) >= 2, 'باید خط بلند و tab را گزارش کند');
        $t->assertSame([], $cs->check("<?php \$x = 1;\n"), 'کد پاک باید بدون نقض باشد');
    });
};
