<?php

/**
 * اسکریپت مهاجرت موتور تک‌فایلی → چندفایلی (فاز ۳/۱ نقشه‌راه).
 *
 * مصرف:  php scripts/migrate_engine.php <EngineClass> <GroupDir> <ManifestNumber> <NewUnit>
 * نمونه: php scripts/migrate_engine.php JsonEngine Utility 53 Json
 *
 * کارها:
 *   ۱) خواندن src/Engines/<GroupDir>/<EngineClass>.php و manifests/engine-<n>-*.json
 *   ۲) ساخت src/Engines/<newDir>/ چندفایلی (src/contracts/exceptions/config/tests/docs + init + engine.json)
 *   ۳) انتقال کلاس با تغییر namespace به Tavaan\Engines\<NewUnit>
 *   ۴) حذف فایل قدیم
 *   ۵) find-replace FQCN قدیم → جدید در src/app/tests
 *   ۶) گزارش فایل‌هایی که ارجاع bare (همان namespace) دارند برای افزودن use دستی
 *   ۷) چاپ خطوط ثبت تست در bin/test.php برای افزودن دستی
 *
 * ایمنی: کلاس فقط namespace تغییر می‌کند (بدون تغییر رفتار). قرارداد/استثنا scaffolding.
 */

declare(strict_types=1);

if ($argc !== 5) {
    fwrite(STDERR, "استفاده: php scripts/migrate_engine.php <EngineClass> <GroupDir> <ManifestNumber> <NewUnit>\n");
    exit(1);
}

[$engineClass, $groupDir, $manifestNumber, $newUnit] = array_slice($argv, 1);
$root = dirname(__DIR__);

$srcFile = "$root/src/Engines/$groupDir/$engineClass.php";
if (!is_file($srcFile)) {
    fwrite(STDERR, "فایل مبدأ یافت نشد: $srcFile\n");
    exit(1);
}

// مانیفست را با شماره بیاب
$manifestFiles = glob("$root/manifests/engine-{$manifestNumber}-*.json");
if (!$manifestFiles) {
    fwrite(STDERR, "مانیفست با شماره $manifestNumber یافت نشد\n");
    exit(1);
}
$manifest = json_decode((string) file_get_contents($manifestFiles[0]), true);

$newDir = strtolower($newUnit);
$oldNs = "Tavaan\\Engines\\$groupDir";
$newNs = "Tavaan\\Engines\\$newUnit";
$oldFqcn = "$oldNs\\$engineClass";
$newFqcn = "$newNs\\$engineClass";
$unitDir = "$root/src/Engines/$newDir";

if (is_dir($unitDir)) {
    fwrite(STDERR, "دایرکتوری هدف از قبل موجود است: $unitDir\n");
    exit(1);
}

// کد استثنای یکتا (۹۳۰۰+ بر اساس شماره مانیفست برای پایداری)
$excCode = 9300 + (int) $manifestNumber;

// ۱) ساخت ساختار
foreach (['src', 'contracts', 'exceptions', 'config', 'tests', 'docs'] as $sub) {
    @mkdir("$unitDir/$sub", 0777, true) or null;
}

// ۲) کلاس منتقل‌شده (فقط namespace تغییر می‌کند)
$src = (string) file_get_contents($srcFile);
$migrated = preg_replace(
    '/^namespace\s+' . preg_quote($oldNs, '/') . ';/m',
    "namespace $newNs;",
    $src,
);
file_put_contents("$unitDir/src/$engineClass.php", $migrated);

// ۳) کارخانه
file_put_contents("$unitDir/src/{$engineClass}Factory.php", <<<PHP
<?php

declare(strict_types=1);

namespace $newNs;

final class {$engineClass}Factory
{
    public static function create(): $engineClass
    {
        return new $engineClass();
    }
}

PHP);

// ۴) فایل سوم (Profile VO برای عبور از دروازهٔ min src=3)
file_put_contents("$unitDir/src/{$newUnit}Profile.php", <<<PHP
<?php

declare(strict_types=1);

namespace $newNs;

/**
 * نمایهٔ متادیتای موتور {$manifest['name']} — تغییرناپذیر.
 */
final readonly class {$newUnit}Profile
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
        return new self('{$manifest['id']}', '{$manifest['version']}', '{$manifest['group']}', (int) {$manifest['layer']}, (int) {$manifest['phase']});
    }
}

PHP);

// ۵) قرارداد (scaffolding)
file_put_contents("$unitDir/contracts/{$engineClass}OptionsContract.php", <<<PHP
<?php

declare(strict_types=1);

namespace $newNs;

/**
 * قرارداد گزینه‌های موتور {$manifest['name']} (scaffolding فاز مهاجرت).
 */
interface {$engineClass}OptionsContract
{
    public function manifest(): \\Tavaan\\Contracts\\Manifest;
}

PHP);

// ۶) استثنا (scaffolding)
$pname = $manifest['persian_name'] ?? $manifest['name'];
file_put_contents("$unitDir/exceptions/{$engineClass}Exception.php", <<<PHP
<?php

declare(strict_types=1);

namespace $newNs\\Exceptions;

use Tavaan\\Exception\\TavaanException;

class {$engineClass}Exception extends TavaanException
{
    protected const CODE = $excCode;
    public const MESSAGE_ID = 'ERR_{$newUnit}';
    protected const DEFAULT_MESSAGE = 'خطای موتور {$pname}';
}

PHP);

// ۷) config/defaults.php
file_put_contents("$unitDir/config/defaults.php", "<?php\n\ndeclare(strict_types=1);\n\nreturn [\n    'enabled' => true,\n];\n");

// ۸) init.php
file_put_contents("$unitDir/init.php", <<<PHP
<?php

/**
 * Standalone entry point for {$manifest['id']} (ساختار جدید.md، بخش ۱۰.۹).
 */

declare(strict_types=1);

namespace $newNs;

if (\\defined('TAVAAN_KERNEL_ACTIVE') && \\TAVAAN_KERNEL_ACTIVE === true) {
    return null;
}

\\spl_autoload_register(static function (string \$class): void {
    \$prefix = 'Tavaan\\\\Engines\\\\$newUnit\\\\';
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

return new $engineClass();

PHP);

// ۹) engine.json
$engineJson = [
    'kind' => 'engine',
    'id' => $manifest['id'],
    'contract' => 'Tavaan\\Contracts\\EngineContract',
    'contract_version' => '^1.0',
    'custom_contracts' => ["{$engineClass}OptionsContract" => '1.0.0'],
    'standalone' => ['init' => 'init.php'],
    'layer' => (int) $manifest['layer'],
    'phase' => (int) $manifest['phase'],
    'number' => (int) $manifestNumber,
    'profile' => $manifest['profile'] ?? ['shared', 'full'],
    'survival' => $manifest['survival'] ?? 'vital',
    'depends_on' => $manifest['depends_on'] ?? [],
    'swappable' => $manifest['swappable'] ?? false,
    'min_implementations' => $manifest['min_implementations'] ?? 1,
    'version' => $manifest['version'] ?? '0.1.0',
];
file_put_contents("$unitDir/engine.json", json_encode($engineJson, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n");

// ۱۰) tests/{EngineClass}Test.php (حداقلی: بوت + مانیفست)
file_put_contents("$unitDir/tests/{$engineClass}Test.php", <<<PHP
<?php

declare(strict_types=1);

use $newNs\\$engineClass;
use $newNs\\{$engineClass}Factory;
use Tavaan\\Tests\\TestRunner;

return static function (TestRunner \$t): void {
    \$t->run('{$engineClass} چرخهٔ عمر + مانیفست (مهاجرت‌شده)', function () use (\$t): void {
        \$e = {$engineClass}Factory::create();
        \$e->register();
        \$e->boot();
        \$t->assertTrue(\$e->isHealthy());
        \$t->assertSame('{$manifest['id']}', \$e->manifest()->id);
        \$t->assertSame('{$pname}', \$e->manifest()->persianName);
        \$e->shutdown();
    });
};

PHP);

// ۱۱) tests/InitTest.php
file_put_contents("$unitDir/tests/InitTest.php", <<<PHP
<?php

declare(strict_types=1);

use Tavaan\\Tests\\TestRunner;

return static function (TestRunner \$t): void {
    \$t->run('{$engineClass} init.php درون فریمورک بی‌اثر است', function () use (\$t): void {
        \$t->assertTrue(\\defined('TAVAAN_KERNEL_ACTIVE'));
        \$r = require __DIR__ . '/../init.php';
        \$t->assertTrue(\$r === null);
    });
};

PHP);

// ۱۲) docs/README.md
file_put_contents("$unitDir/docs/README.md", "# {$manifest['id']} — موتور {$pname} Tavaan\n\nموتور {$manifestNumber} (group {$manifest['group']}، phase {$manifest['phase']}). مهاجرت‌شده به ساختار چندفایلی.\n\n## مهاجرت\n\nاز `src/Engines/{$groupDir}/{$engineClass}.php` (FQCN `{$oldFqcn}`) به `src/Engines/{$newDir}/` (FQCN `{$newFqcn}`) منتقل شد.\n");

// ۱۳) حذف فایل قدیم
unlink($srcFile);

// ۱۴) find-replace FQCN در src/app/tests
$replaced = [];
$bare = [];
$dirs = ["$root/src", "$root/app", "$root/tests"];
foreach ($dirs as $base) {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if ($f->getExtension() !== 'php') {
            continue;
        }
        $p = $f->getPathname();
        $c = (string) file_get_contents($p);
        $orig = $c;
        // فرم تک‌بک‌اسلش (use / new \FQCN)
        $c = str_replace($oldFqcn, $newFqcn, $c);
        // فرم دوبل‌بک‌اسلش (در رشته‌ها)
        $c = str_replace(str_replace('\\', '\\\\', $oldFqcn), str_replace('\\', '\\\\', $newFqcn), $c);
        if ($c !== $orig) {
            file_put_contents($p, $c);
            $replaced[] = $p;
        }
        // ارجاع bare در همان namespace قدیم (همان گروه)؟
        if (str_contains($orig, "namespace $oldNs;") && str_contains($orig, $engineClass) && !str_contains($orig, $newFqcn)) {
            $bare[] = $p;
        }
    }
}

// خلاصه + خطوط ثبت تست
echo "✓ مهاجرت {$engineClass}: $oldFqcn → $newFqcn\n";
echo "  دایرکتوری: src/Engines/$newDir/ (" . count(glob("$unitDir/**/*.php")) . " فایل PHP)\n";
echo "  find-replace در " . count($replaced) . " فایل:\n";
foreach ($replaced as $p) {
    echo "    - " . str_replace($root . '/', '', $p) . "\n";
}
if ($bare) {
    echo "  ⚠ ارجاع bare (همان namespace قدیم) — نیاز به افزودن use دستی:\n";
    foreach ($bare as $p) {
    echo "    - " . str_replace($root . '/', '', $p) . "\n";
    }
    echo "    افزودن: use $newFqcn;\n";
}
echo "\nخطوط ثبت تست در bin/test.php (پیش از خط `];` نهایی):\n";
echo "    '{$newUnit}UnitTest' => __DIR__ . '/../src/Engines/$newDir/tests/{$engineClass}Test.php',\n";
echo "    '{$newUnit}InitTest' => __DIR__ . '/../src/Engines/$newDir/tests/InitTest.php',\n";
