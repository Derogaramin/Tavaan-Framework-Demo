<?php

/**
 * راه‌انداز مهاجرت دسته‌ای همهٔ موتورهای تک‌فایلی باقی‌مانده → ساختار چندفایلی.
 *
 * مصرف: php scripts/migrate_all.php
 *
 * کارها (یک‌جا):
 *   ۱) ساخت نمایهٔ مانیفست (id → data) از manifests/engine-*.json
 *   ۲) برشمردن موتورهای تک‌فایلی در گروه‌های PascalCase (با استثنای واحدهای مهاجرت‌شده و AbstractEngine)
 *   ۳) استخراج manifest id از هر موتور + محاسبهٔ نام واحد (با نگاشت کلمات رزرو‌شده) + مانیفست‌یابی
 *   ۴) ساخت ساختار چندفایلی هر موتور (src/{Engine,Factory,Profile} + contracts/exceptions/config/tests/docs/init/engine.json)
 *      — کلاس فقط namespace تغییر می‌کند (بدون تغییر رفتار)
 *   ۵) حذف فایل‌های قدیم
 *   ۶) یک پاس find-replace سراسری (oldFqcn → newFqcn) روی src/app/tests
 *   ۷) رفع خودکار ارجاعات bare: افزودن use-statement برای ارجاعات به موتورهای مهاجرت‌شدهٔ دیگر
 *   ۸) ثبت خودکار آزمون‌ها در bin/test.php
 *
 * آزمون‌ها امن هستند (create + manifest، بدون boot) تا وابستگی‌های زمان اجرا مانع نشوند.
 */

declare(strict_types=1);

$root = dirname(__DIR__);
$enginesRoot = "$root/src/Engines";

// واحدهای مهاجرت‌شدهٔ پیشین (دایرکتوری‌های lowercase)
$migrated = ['clock', 'math', 'json', 'number', 'date', 'xml', 'uuid', 'errorhandler'];

// نگاشت کلمات رزرو‌شدهٔ PHP (نام واحد → جایگزین)
$reserved = [
    'string' => 'Str', 'array' => 'Arr', 'match' => 'MatchExpr', 'int' => 'IntType',
    'float' => 'FloatType', 'bool' => 'BoolType', 'null' => 'NullType', 'void' => 'VoidType',
    'object' => 'ObjectType', 'iterable' => 'IterableType', 'mixed' => 'MixedType',
    'never' => 'NeverType', 'true' => 'TrueType', 'false' => 'FalseType',
    'callable' => 'CallableType', 'static' => 'StaticType', 'self' => 'SelfType',
    'parent' => 'ParentType', 'fn' => 'FnType', 'enum' => 'EnumType', 'readonly' => 'ReadonlyType',
];

// ۱) نمایهٔ مانیفست
$manifestIndex = [];
foreach (glob("$root/manifests/engine-*.json") as $mf) {
    $data = json_decode((string) file_get_contents($mf), true);
    if (isset($data['id'])) {
        $manifestIndex[$data['id']] = $data;
    }
}

// ۲+۳) برشمردن موتورها + محاسبهٔ پارامترها
$jobs = [];
$skipped = [];
foreach (glob("$enginesRoot/*", GLOB_ONLYDIR) as $groupDirPath) {
    $groupName = basename($groupDirPath);
    if (in_array($groupName, $migrated, true)) {
        continue;
    }
    foreach (glob("$groupDirPath/*.php") as $engineFile) {
        $engineClass = basename($engineFile, '.php');
        if ($engineClass === 'AbstractEngine') {
            continue;
        }
        $src = (string) file_get_contents($engineFile);
        if (!preg_match("/id:\s*'([^']+)'/", $src, $m)) {
            $skipped[] = "$engineClass: manifest id یافت نشد";
            continue;
        }
        $id = $m[1];
        if (!isset($manifestIndex[$id])) {
            $skipped[] = "$engineClass: مانیفست برای id=$id یافت نشد";
            continue;
        }
        $man = $manifestIndex[$id];
        // نام واحد: حذف پسوند Engine (در صورت وجود)
        $unit = $engineClass;
        if (str_ends_with($unit, 'Engine')) {
            $unit = substr($unit, 0, -strlen('Engine'));
        }
        $unitLower = strtolower($unit);
        if (isset($reserved[$unitLower])) {
            $unit = $reserved[$unitLower];
        }
        $dir = strtolower($unit);
        $oldNs = "Tavaan\\Engines\\$groupName";
        $newNs = "Tavaan\\Engines\\$unit";
        $oldFqcn = "$oldNs\\$engineClass";
        $newFqcn = "$newNs\\$engineClass";
        $unitDir = "$enginesRoot/$dir";
        // رفع تصادف نام دایرکتوری
        if (is_dir($unitDir)) {
            $unit = $unit . $groupName;
            $dir = strtolower($unit);
            $newNs = "Tavaan\\Engines\\$unit";
            $newFqcn = "$newNs\\$engineClass";
            $unitDir = "$enginesRoot/$dir";
        }
        $jobs[] = compact('engineClass', 'groupName', 'engineFile', 'src', 'man', 'id', 'unit', 'dir', 'unitDir', 'oldNs', 'newNs', 'oldFqcn', 'newFqcn');
    }
}

echo "موتورهای قابل مهاجرت: " . count($jobs) . "\n";
if ($skipped) {
    echo "رد‌شده‌ها:\n  " . implode("\n  ", $skipped) . "\n";
}

// ۴) نقشهٔ className → newFqcn برای رفع bare
$classMap = [];
foreach ($jobs as $j) {
    $classMap[$j['engineClass']] = $j['newFqcn'];
}

// ۵) مهاجرت هر موتور
$excCounter = 9400;
foreach ($jobs as $j) {
    ['engineClass' => $ec, 'unit' => $unit, 'dir' => $dir, 'unitDir' => $ud,
     'newNs' => $ns, 'man' => $man, 'src' => $src, 'oldNs' => $oldNs,
     'oldFqcn' => $oldFqcn, 'newFqcn' => $newFqcn, 'groupName' => $gn] = $j;
    foreach (['src', 'contracts', 'exceptions', 'config', 'tests', 'docs'] as $sub) {
        @mkdir("$ud/$sub", 0777, true);
    }
    // کلاس منتقل‌شده (فقط namespace)
    $migratedSrc = preg_replace('/^namespace\s+' . preg_quote($oldNs, '/') . ';/m', "namespace $ns;", $src);
    file_put_contents("$ud/src/$ec.php", $migratedSrc);
    // factory
    file_put_contents("$ud/src/{$ec}Factory.php", <<<PHP
<?php

declare(strict_types=1);

namespace $ns;

final class {$ec}Factory
{
    public static function create(): $ec
    {
        return new $ec();
    }
}

PHP);
    // profile VO
    $pid = $man['id'];
    $pver = $man['version'] ?? '0.1.0';
    $pgrp = $man['group'] ?? 'core';
    $player = (int) ($man['layer'] ?? 0);
    $pphase = (int) ($man['phase'] ?? 0);
    file_put_contents("$ud/src/{$unit}Profile.php", <<<PHP
<?php

declare(strict_types=1);

namespace $ns;

/**
 * نمایهٔ متادیتای موتور {$man['name']} — تغییرناپذیر.
 */
final readonly class {$unit}Profile
{
    public function __construct(
        public string \$id,
        public string \$version,
        public string \$group,
        public int \$layer,
        public int \$phase,
    ) {
    }

    public static function fromManifest(): self
    {
        return new self('$pid', '$pver', '$pgrp', $player, $pphase);
    }
}

PHP);
    // contract
    file_put_contents("$ud/contracts/{$ec}OptionsContract.php", <<<PHP
<?php

declare(strict_types=1);

namespace $ns;

/**
 * قرارداد گزینه‌های موتور {$man['name']} (scaffolding فاز مهاجرت).
 */
interface {$ec}OptionsContract
{
    public function manifest(): \\Tavaan\\Contracts\\Manifest;
}

PHP);
    // exception
    $excCode = $excCounter++;
    $pname = str_replace("'", "\\'", $man['persian_name'] ?? $man['name']);
    file_put_contents("$ud/exceptions/{$ec}Exception.php", <<<PHP
<?php

declare(strict_types=1);

namespace $ns\\Exceptions;

use Tavaan\\Exception\\TavaanException;

class {$ec}Exception extends TavaanException
{
    protected const CODE = $excCode;
    public const MESSAGE_ID = 'ERR_{$unit}';
    protected const DEFAULT_MESSAGE = 'خطای موتور {$pname}';
}

PHP);
    // config
    file_put_contents("$ud/config/defaults.php", "<?php\n\ndeclare(strict_types=1);\n\nreturn [\n    'enabled' => true,\n];\n");
    // init.php
    file_put_contents("$ud/init.php", <<<PHP
<?php

/**
 * Standalone entry point for {$pid} (ساختار جدید.md، بخش ۱۰.۹).
 */

declare(strict_types=1);

namespace $ns;

if (\\defined('TAVAAN_KERNEL_ACTIVE') && \\TAVAAN_KERNEL_ACTIVE === true) {
    return null;
}

\\spl_autoload_register(static function (string \$class): void {
    \$prefix = 'Tavaan\\\\Engines\\\\{$unit}\\\\';
    if (!\\str_starts_with(\$class, \$prefix)) {
        return;
    }
    \$rest = \\str_replace('\\\\', '/', \\substr(\$class, \\strlen(\$prefix)));
    foreach (['src', 'contracts', 'exceptions'] as \$sub) {
        \$path = __DIR__ . '/' . \$sub . '/' . \$rest . '.php';
        if (\\is_file(\$path)) {
            require \$path;

            return;
        }
    }
});

return new $ec();

PHP);
    // engine.json
    $engineJson = [
        'kind' => 'engine', 'id' => $man['id'], 'contract' => 'Tavaan\\Contracts\\EngineContract',
        'contract_version' => '^1.0', 'custom_contracts' => ["{$ec}OptionsContract" => '1.0.0'],
        'standalone' => ['init' => 'init.php'], 'layer' => (int) ($man['layer'] ?? 0),
        'phase' => (int) ($man['phase'] ?? 0), 'number' => (int) ($man['number'] ?? 0),
        'profile' => $man['profile'] ?? ['shared', 'full'], 'survival' => $man['survival'] ?? 'vital',
        'depends_on' => $man['depends_on'] ?? [], 'swappable' => $man['swappable'] ?? false,
        'min_implementations' => $man['min_implementations'] ?? 1, 'version' => $man['version'] ?? '0.1.0',
    ];
    file_put_contents("$ud/engine.json", json_encode($engineJson, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n");
    // test (ایمن: create + manifest، بدون boot)
    $idEsc = $man['id'];
    $pnameEsc = str_replace("'", "\\'", $man['persian_name'] ?? $man['name']);
    file_put_contents("$ud/tests/{$ec}Test.php", <<<PHP
<?php

declare(strict_types=1);

use $ns\\$ec;
use $ns\\{$ec}Factory;
use Tavaan\\Tests\\TestRunner;

return static function (TestRunner \$t): void {
    \$t->run('{$ec} مانیفست (مهاجرت‌شده)', function () use (\$t): void {
        \$e = {$ec}Factory::create();
        \$t->assertSame('{$idEsc}', \$e->manifest()->id);
        \$t->assertSame('{$pnameEsc}', \$e->manifest()->persianName);
    });
};

PHP);
    // init test
    file_put_contents("$ud/tests/InitTest.php", <<<PHP
<?php

declare(strict_types=1);

use Tavaan\\Tests\\TestRunner;

return static function (TestRunner \$t): void {
    \$t->run('{$ec} init.php درون فریمورک بی‌اثر است', function () use (\$t): void {
        \$t->assertTrue(\\defined('TAVAAN_KERNEL_ACTIVE'));
        \$r = require __DIR__ . '/../init.php';
        \$t->assertTrue(\$r === null);
    });
};

PHP);
    // docs
    file_put_contents("$ud/docs/README.md", "# {$man['id']} — موتور {$pname} Tavaan\n\nموتور {$man['number']} (group {$man['group']}، phase {$man['phase']}). مهاجرت‌شده به ساختار چندفایلی.\n\n## مهاجرت\n\nاز `src/Engines/{$gn}/{$ec}.php` (FQCN `{$oldFqcn}`) به `src/Engines/{$dir}/` (FQCN `{$newFqcn}`) منتقل شد.\n");
}

// ۶) حذف فایل‌های قدیم
foreach ($jobs as $j) {
    unlink($j['engineFile']);
}
// حذف دایرکتوری‌های گروه خالی
foreach (glob("$enginesRoot/*", GLOB_ONLYDIR) as $g) {
    $count = count(glob("$g/*.php"));
    if ($count === 0 && !in_array(basename($g), $migrated, true)) {
        @rmdir($g);
    }
}

// ۷) find-replace سراسری
$dirs = ["$root/src", "$root/app", "$root/tests"];
$replacedCount = 0;
foreach ($dirs as $base) {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if ($f->getExtension() !== 'php') {
            continue;
        }
        $p = $f->getPathname();
        $c = (string) file_get_contents($p);
        $orig = $c;
        foreach ($jobs as $j) {
            $c = str_replace($j['oldFqcn'], $j['newFqcn'], $c);
            $c = str_replace(str_replace('\\', '\\\\', $j['oldFqcn']), str_replace('\\', '\\\\', $j['newFqcn']), $c);
        }
        if ($c !== $orig) {
            file_put_contents($p, $c);
            $replacedCount++;
        }
    }
}

// ۸) رفع خودکار ارجاعات bare (افزودن use-statement)
$useFixes = 0;
foreach ($jobs as $j) {
    $file = $j['unitDir'] . '/src/' . $j['engineClass'] . '.php';
    $content = (string) file_get_contents($file);
    $usesToAdd = [];
    foreach ($classMap as $cls => $fqcn) {
        if ($cls === $j['engineClass']) {
            continue;
        }
        // ارجاع bare: $cls به‌عنوان واژه، نه پس از \ و نه بخشی از واژهٔ دیگر
        if (preg_match('/(?<![\w\\\\])' . preg_quote($cls, '/') . '\b/', $content)) {
            $usePattern = '/^use\s+' . preg_quote($fqcn, '/') . ';/m';
            if (!preg_match($usePattern, $content)) {
                $usesToAdd[] = "use $fqcn;";
            }
        }
    }
    if ($usesToAdd) {
        $usesToAdd = array_unique($usesToAdd);
        sort($usesToAdd);
        $content = preg_replace('/^(namespace\s+[^;]+;)/m', "$1\n" . implode("\n", $usesToAdd), $content, 1);
        file_put_contents($file, $content);
        $useFixes += count($usesToAdd);
    }
}

// ۹) ثبت خودکار آزمون‌ها در bin/test.php
$binTest = (string) file_get_contents("$root/bin/test.php");
$marker = "];\n\nforeach (\$suites";
$lines = '';
foreach ($jobs as $j) {
    $key = ucfirst($j['dir']) . 'UnitTest';
    $lines .= "    '{$key}' => __DIR__ . '/../src/Engines/{$j['dir']}/tests/{$j['engineClass']}Test.php',\n";
    $keyI = ucfirst($j['dir']) . 'InitTest';
    $lines .= "    '{$keyI}' => __DIR__ . '/../src/Engines/{$j['dir']}/tests/InitTest.php',\n";
}
if (strpos($binTest, $marker) !== false) {
    $binTest = str_replace($marker, $lines . $marker, $binTest);
    file_put_contents("$root/bin/test.php", $binTest);
    echo "✓ آزمون‌ها در bin/test.php ثبت شدند\n";
} else {
    echo "⚠ نشانگر bin/test.php یافت نشد — خطوط:\n$lines\n";
}

echo "\n=== خلاصه ===\n";
echo "مهاجرت‌شده: " . count($jobs) . " موتور\n";
echo "find-replace در $replacedCount فایل\n";
echo "use-statement افزودنی: $useFixes\n";
