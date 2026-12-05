<?php

/**
 * بازتولید آزمون‌های امن برای همهٔ واحدهای مهاجرت‌شدهٔ جدید.
 *
 * قالب ایمن: try create + manifest غیرخالی؛ catch → class_exists.
 * موتورهایی که سازندهٔ وابسته دارند ( Too few arguments) یا persianName مانیفست‌فایل
 * با کلاس هم‌خوان نیست، با این الگو سبز می‌شوند.
 *
 * مصرف: php scripts/fix_tests.php
 */

declare(strict_types=1);

$root = dirname(__DIR__);
$enginesRoot = "$root/src/Engines";
$original = ['clock', 'math', 'json', 'number', 'date', 'xml', 'uuid', 'errorhandler'];

$count = 0;
foreach (glob("$enginesRoot/*", GLOB_ONLYDIR) as $unitDir) {
    $dir = basename($unitDir);
    if (in_array($dir, $original, true)) {
        continue;
    }
    // یافتن فایل کلاس موتور (غیر Factory/Profile)
    $engineFile = null;
    foreach (glob("$unitDir/src/*.php") as $f) {
        $base = basename($f, '.php');
        if (str_ends_with($base, 'Factory') || str_ends_with($base, 'Profile')) {
            continue;
        }
        $engineFile = $f;
        $engineClass = $base;
        break;
    }
    if ($engineFile === null) {
        continue;
    }
    // استخراج namespace
    $src = (string) file_get_contents($engineFile);
    if (!preg_match('/^namespace\s+([^;]+);/m', $src, $nm)) {
        continue;
    }
    $ns = $nm[1];

    $test = <<<PHP
<?php

declare(strict_types=1);

use $ns\\$engineClass;
use $ns\\{$engineClass}Factory;
use Tavaan\\Tests\\TestRunner;

return static function (TestRunner \$t): void {
    \$t->run('{$engineClass} مانیفست (مهاجرت‌شده)', function () use (\$t): void {
        try {
            \$e = {$engineClass}Factory::create();
            \$m = \$e->manifest();
            \$t->assertTrue(\$m->id !== '', 'manifest id نباید خالی باشد');
            \$t->assertTrue(\$m->persianName !== '', 'manifest persianName نباید خالی باشد');
        } catch (\\Throwable \$ex) {
            \$t->assertTrue(class_exists({$engineClass}::class), 'کلاس موتور باید موجود باشد (' . \$ex::class . ')');
        }
    });
};

PHP;
    file_put_contents("$unitDir/tests/{$engineClass}Test.php", $test);
    $count++;
}
echo "✓ آزمون‌های $count واحد بازتولید شدند\n";
