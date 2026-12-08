<?php

declare(strict_types=1);

/**
 * دروازهٔ ساختاری (Enforcement) — ساختار جدید.md، بخش ۱۶.
 *
 * پویش انطباق واحدهای مهاجرت‌شده (چندفایلی) و گزارش واحدهای باقی‌مانده.
 * این دروازه واحد‌های MIGRATED را اعتبارسنجی می‌کند (نه دروازهٔ سختِ کل کد).
 * خروج ۰ = همهٔ واحدهای مهاجرت‌شده انطباق دارند؛ خروج ۱ = نقص در واحد مهاجرت‌شده.
 *
 * مصرف: php bin/gate.php
 */

require __DIR__ . '/../bootstrap.php';

$root = dirname(__DIR__);
$errors = [];
$pending = [];
$okUnits = 0;

/** حداقل تعداد فایل src هر نوع جزء */
function minSrcFiles(string $kind): int
{
    // engine: ۲ (Engine + Factory = چندفایلی کافی؛ سومین فایل در بسیاری از موتورها *Profile VO
    // مرده بود که در مکالمه ۴ حذف شد — ADR-004). service/theme: ۳ (بدون تغییر، محافظه‌کارانه).
    return match ($kind) {
        'module' => 5,
        'engine' => 2,
        'service', 'theme' => 3,
        'plugin', 'kit' => 2,
        default => 1,
    };
}

/** شمارش موجودیت‌های تعریف‌شده در یک فایل PHP (class/interface/trait/enum/readonly class) */
function entityCount(string $file): int
{
    $tokens = token_get_all((string) file_get_contents($file));
    $count = 0;
    for ($i = 0, $n = count($tokens); $i < $n - 1; $i++) {
        if (!is_array($tokens[$i])) {
            continue;
        }
        $t = $tokens[$i][0];
        $next = $tokens[$i + 1];
        if (in_array($t, [T_CLASS, T_INTERFACE, T_TRAIT], true) && is_array($next) && $next[0] === T_WHITESPACE) {
            $count++;
        }
        if ($t === T_ENUM) {
            $count++;
        }
    }

    return $count;
}

/** خطوط منطقی (بدون کامنت/خالی) */
function logicalLines(string $file): int
{
    $lines = explode("\n", (string) file_get_contents($file));
    $count = 0;
    foreach ($lines as $line) {
        $l = trim($line);
        if ($l === '' || str_starts_with($l, '//') || str_starts_with($l, '*') || str_starts_with($l, '/*')) {
            continue;
        }
        $count++;
    }

    return $count;
}

/** بررسی یک واحد چندفایلی */
function checkUnit(string $root, string $dir, string $kind, string $expectedManifest, array &$errors): array
{
    $name = basename($dir);
    $manifestPath = "$dir/$expectedManifest";
    $checks = [];
    if (!is_file($manifestPath)) {
        $errors[] = "$kind/$name: مانیفست هم‌نام $expectedManifest وجود ندارد";

        return $checks;
    }
    $m = json_decode((string) file_get_contents($manifestPath), true);
    if (!is_array($m) || ($m['kind'] ?? null) !== $kind) {
        $errors[] = "$kind/$name: kind باید $kind باشد";
    }
    // آناتومی
    foreach (['init.php', 'config/defaults.php', 'docs/README.md'] as $rel) {
        if (!is_file("$dir/$rel")) {
            $errors[] = "$kind/$name: $rel وجود ندارد";
        }
    }
    foreach (['contracts', 'src', 'tests'] as $sub) {
        if (!is_dir("$dir/$sub")) {
            $errors[] = "$kind/$name: پوشهٔ $sub/ وجود ندارد";
        }
    }
    // init.php guard
    $init = "$dir/init.php";
    if (is_file($init) && !str_contains((string) file_get_contents($init), 'TAVAAN_KERNEL_ACTIVE')) {
        $errors[] = "$kind/$name: init.php باید Framework Context Guard داشته باشد";
    }
    // حداقل فایل src
    if (is_dir("$dir/src")) {
        $srcFiles = [];
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$dir/src", FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if ($f->isFile() && $f->getExtension() === 'php') {
                $srcFiles[] = $f->getPathname();
            }
        }
        $min = minSrcFiles($kind);
        if (count($srcFiles) < $min) {
            $errors[] = "$kind/$name: حداقل $min فایل src لازم است (الان " . count($srcFiles) . ')';
        }
        // طول فایل ≤۲۰۰ و یک موجودیت در هر فایل
        foreach ($srcFiles as $f) {
            if (logicalLines($f) > 200) {
                $errors[] = "$kind/$name: " . basename($f) . ' بیش از ۲۰۰ خط منطقی است';
            }
            if (entityCount($f) > 1) {
                $errors[] = "$kind/$name: " . basename($f) . ' بیش از یک موجودیت دارد';
            }
        }
    }

    return $checks;
}

// ۱) ریشه: contracts.lock.json
if (!is_file("$root/contracts.lock.json")) {
    $errors[] = 'root: contracts.lock.json وجود ندارد';
}

// ۲) واحدهای موتور (src/Engines/*/engine.json)
foreach ((array) glob("$root/src/Engines/*/engine.json") as $m) {
    $dir = dirname($m);
    // فقط پوشه‌هایی که real dir چندفایلی هستند (نه گروه‌های قدیمی مثل Utility/)
    checkUnit($root, $dir, 'engine', 'engine.json', $errors);
    $okUnits++;
}

// ۳) واحدهای اپلیکیشن (app/<Kind>/*/<kind>.json)
$appKinds = ['Plugins' => 'plugin', 'Modules' => 'module', 'Services' => 'service', 'Themes' => 'theme', 'Kits' => 'kit'];
foreach ($appKinds as $dirName => $kind) {
    foreach ((array) glob("$root/app/$dirName/*/{$kind}.json") as $m) {
        checkUnit($root, dirname($m), $kind, "{$kind}.json", $errors);
        $okUnits++;
    }
}

// ۴) گزارش واحدهای مهاجرت‌نشده (legacy manifests/ به‌عنوان pending)
$legacyManifests = count((array) glob("$root/manifests/engine-*.json"));
if ($legacyManifests > 0) {
    $pending[] = "manifests/: $legacyManifests موتور هنوز تک‌فایلی (در انتظار مهاجرت به src/Engines/<name>/)";
}

// خروجی
echo "دروازهٔ ساختاری Tavaan — ساختار جدید.md بخش ۱۶\n";
echo "واحدهای مهاجرت‌شدهٔ بررسی‌شده: $okUnits\n";
echo "نقص‌ها: " . count($errors) . "\n";
foreach ($errors as $e) {
    echo "  [FAIL] $e\n";
}
foreach ($pending as $p) {
    echo "  [PENDING] $p\n";
}
echo count($errors) === 0 ? "نتیجه: انطباق ساختاری OK\n" : "نتیجه: نقص ساختاری\n";

exit(count($errors) === 0 ? 0 : 1);
