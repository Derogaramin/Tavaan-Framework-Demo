<?php

declare(strict_types=1);

use Tavaan\Exception\Infrastructure\FileNotFound;
use Tavaan\Exception\Infrastructure\PathTraversal;
use Tavaan\Engines\File\FileEngine;
use Tavaan\Engines\StaticAnalyzer\StaticAnalyzerEngine;
use Tavaan\Engines\StaticAnalyzer\StaticAnalyzerEngineFactory;
use Tavaan\Engines\StaticAnalyzer\Violation;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور Static Analyzer (موتور ۸۹، گروه ۹).
 *
 * پوشش: قواعد (eval/exec/unserialize/exit → خط + شدت)؛ بدون false-positive
 * ('no eval(' در رشته + // eval( در کامنت → پرچم‌نخورده)؛ PathGuard
 * (../../etc/passwd → PathTraversal)؛ پیچیدگی سیکلوماتیک (۵ شاخه → ۶)؛
 * فایل ناموجود → FileNotFound؛ کارخانه.
 */

return static function (TestRunner $t): void {
    // کارخانه بدون FileEngine سازنده می‌سازد + dependsOn file.
    $t->run('StaticAnalyzer factory + dependsOn file', function () use ($t): void {
        $e = StaticAnalyzerEngineFactory::create();
        $t->assertInstanceOf(StaticAnalyzerEngine::class, $e);
        $t->assertSame('engine.static-analyzer', $e->manifest()->id);
        $t->assertSame(['engine.file'], $e->manifest()->dependsOn);
    });

    // قواعد: eval/exec/unserialize/exit → Violation با خط + شدت.
    $t->run('StaticAnalyzer rules: eval/exec/unserialize/exit → line + severity', function () use ($t): void {
        $sa = new StaticAnalyzerEngine();
        $src = "<?php\neval(\$x);\nexec('ls');\n\$d = unserialize(\$s);\nexit(1);\nvar_dump(\$y);";
        $violations = $sa->violations($src);
        $byRule = [];
        foreach ($violations as $v) {
            $byRule[$v->rule] = $v;
        }
        $t->assertTrue(isset($byRule['eval']), 'eval باید شناسایی شود');
        $t->assertSame(Violation::CRITICAL, $byRule['eval']->severity);
        $t->assertSame(2, $byRule['eval']->line, 'eval در خط ۲');
        $t->assertTrue(isset($byRule['exec']));
        $t->assertSame(Violation::CRITICAL, $byRule['exec']->severity);
        $t->assertTrue(isset($byRule['unserialize']));
        $t->assertSame(Violation::HIGH, $byRule['unserialize']->severity);
        $t->assertTrue(isset($byRule['exit']));
        $t->assertTrue(isset($byRule['var_dump']));
        // backward-compat: analyze() رشته‌ها.
        $msgs = $sa->analyze($src);
        $t->assertTrue(in_array('eval forbidden', $msgs, true));
        $t->assertTrue(in_array('var_dump forbidden', $msgs, true));
    });

    // بدون false-positive: 'no eval(' در رشته + // eval( در کامنت → پرچم‌نخورده.
    $t->run('StaticAnalyzer no false-positive: eval در رشته/کامنت پرچم نمی‌خورد', function () use ($t): void {
        $sa = new StaticAnalyzerEngine();
        $src = '<?php $s = "no eval( here"; // eval( in comment' . "\n\$x = 1;";
        $t->assertSame([], $sa->analyze($src), 'eval در رشته/کامنت نباید پرچم بخورد');
    });

    // PathGuard: ../../etc/passwd → PathTraversal.
    $t->run('StaticAnalyzer PathGuard: ../../etc/passwd → PathTraversal', function () use ($t): void {
        $file = new FileEngine();
        $file->useRoot(sys_get_temp_dir() . '/tavaan-sa-' . bin2hex(random_bytes(3)));
        $sa = new StaticAnalyzerEngine($file);
        $t->expectException(PathTraversal::class, static function () use ($sa): void {
            $sa->analyzeFile('../../etc/passwd');
        });
    });

    // فایل ناموجود → FileNotFound (نه [] خاموش).
    $t->run('StaticAnalyzer missing file → FileNotFound', function () use ($t): void {
        $file = new FileEngine();
        $file->useRoot(sys_get_temp_dir() . '/tavaan-sa-m-' . bin2hex(random_bytes(3)));
        $sa = new StaticAnalyzerEngine($file);
        $t->expectException(FileNotFound::class, static function () use ($sa): void {
            $sa->analyzeFile('missing.php');
        });
    });

    // analyzeFile بدون FileEngine → standalone: خواندن مستقیم، فایل ناموجود → FileNotFound.
    $t->run('StaticAnalyzer analyzeFile standalone: فایل ناموجود → FileNotFound', function () use ($t): void {
        $sa = new StaticAnalyzerEngine();
        $t->expectException(FileNotFound::class, static function () use ($sa): void {
            $sa->analyzeFile('/tmp/tavaan-nonexistent-' . bin2hex(random_bytes(4)) . '.php');
        });
    });

    // پیچیدگی سیکلوماتیک: ۵ شاخه → ۶.
    $t->run('StaticAnalyzer cyclomatic complexity: ۵ شاخه → ۶', function () use ($t): void {
        $sa = new StaticAnalyzerEngine();
        $src = '<?php function f($a,$b,$c,$d,$e) { if($a){return 1;} if($b){return 2;} if($c){return 3;} if($d){return 4;} if($e){return 5;} return 6; }';
        $cx = $sa->cyclomaticComplexity($src);
        $t->assertSame(1, count($cx));
        $t->assertSame('f', $cx[0]['function']);
        $t->assertSame(6, $cx[0]['complexity'], '۵ if + ۱ = ۶');
    });

    // کد پاک → بدون نقض.
    $t->run('StaticAnalyzer clean code → بدون نقض', function () use ($t): void {
        $sa = new StaticAnalyzerEngine();
        $t->assertSame([], $sa->analyze('<?php $x = 1 + 2; return $x;'));
    });

    // analyzeFile واقعی: فایل با eval → شناسایی.
    $t->run('StaticAnalyzer analyzeFile واقعی: فایل با eval → شناسایی', function () use ($t): void {
        $file = new FileEngine();
        $file->useRoot(sys_get_temp_dir() . '/tavaan-sa-f-' . bin2hex(random_bytes(3)));
        $file->write('bad.php', "<?php\neval(\$_GET['x']);\n");
        $sa = new StaticAnalyzerEngine($file);
        $msgs = $sa->analyzeFile('bad.php');
        $t->assertTrue(in_array('eval forbidden', $msgs, true));
    });
};
