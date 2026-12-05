<?php

declare(strict_types=1);

/**
 * مهاجرت قراردادها از src/Contracts/ (namespace Tavaan\Contracts) به
 * src/Core/Contracts/ (namespace Tavaan\Core\Contracts) با Shim سازگاری عقب‌رو (BC).
 *
 * - قرارداد کانونی در src/Core/Contracts/<X>.php با namespace جدید.
 * - فایل اصلی src/Contracts/<X>.php به Shim تبدیل می‌شود: require_once + class_alias.
 * - ۱۵۲ فایل ارجاع‌دهنده بدون تغییر کار می‌کنند (alias یکسانی ایجاد می‌شود).
 *
 * usage: php scripts/migrate_contracts_to_core.php
 */

$repo = '/home/z/my-project/repos/Tavaan-Framework-Demo';
$srcDir = "$repo/src/Contracts";
$coreDir = "$repo/src/Core/Contracts";

/** @return list<string> */
$topContracts = array_values(array_filter((array) glob("$srcDir/*.php"), 'is_file'));
/** @return list<string> */
$kernelContracts = array_values(array_filter((array) glob("$srcDir/Kernel/*.php"), 'is_file'));

/** تبدیل namespace و ارجاعات داخلی Contracts به Core\Contracts */
function transform(string $content): string
{
    // ۱) namespace
    $content = str_replace(
        ['namespace Tavaan\\Contracts\\Kernel;', 'namespace Tavaan\\Contracts;'],
        ['namespace Tavaan\\Core\\Contracts\\Kernel;', 'namespace Tavaan\\Core\\Contracts;'],
        $content
    );
    // ۲) use statements
    $content = str_replace('use Tavaan\\Contracts\\', 'use Tavaan\\Core\\Contracts\\', $content);
    // ۳) ارجاعات qualified باقی‌مانده (docstrings و ...)
    $content = str_replace('Tavaan\\Contracts\\', 'Tavaan\\Core\\Contracts\\', $content);

    return $content;
}

/** ساخت Shim BC برای یک موجودیت */
function shim(string $relativeFromCore, string $legacyFqcn, string $coreFqcn): string
{
    return <<<PHP
<?php

declare(strict_types=1);

// BC shim (مهاجرت به src/Core): $legacyFqcn → $coreFqcn
// ۱۵۲ فایل ارجاع‌دهنده بدون تغییر کار می‌کنند؛ این فایل فقط alias ثبت می‌کند.
// نکته: بررسی وجود با autoload=false تا بازفراخوانیِ بازگشتیِ autoloader برای همان نام رخ ندهد.
require_once __DIR__ . '/$relativeFromCore';
if (!interface_exists('$legacyFqcn', false) && !class_exists('$legacyFqcn', false)) {
    class_alias('$coreFqcn', '$legacyFqcn');
}

PHP;
}

$migrated = 0;

// قراردادهای بالا‌سطحی
@mkdir($coreDir, 0777, true);
foreach ($topContracts as $file) {
    $name = basename($file, '.php');
    $coreFile = "$coreDir/$name.php";
    if (!is_file($coreFile)) {
        file_put_contents($coreFile, transform((string) file_get_contents($file)));
    }
    file_put_contents($file, shim("../Core/Contracts/$name.php", "Tavaan\\Contracts\\$name", "Tavaan\\Core\\Contracts\\$name"));
    $migrated++;
}

// قراردادهای Kernel
@mkdir("$coreDir/Kernel", 0777, true);
foreach ($kernelContracts as $file) {
    $name = basename($file, '.php');
    $coreFile = "$coreDir/Kernel/$name.php";
    if (!is_file($coreFile)) {
        file_put_contents($coreFile, transform((string) file_get_contents($file)));
    }
    file_put_contents($file, shim("../../Core/Contracts/Kernel/$name.php", "Tavaan\\Contracts\\Kernel\\$name", "Tavaan\\Core\\Contracts\\Kernel\\$name"));
    $migrated++;
}

echo "migrated=$migrated contracts to src/Core/Contracts (with BC shims)\n";
echo "top=" . count($topContracts) . " kernel=" . count($kernelContracts) . "\n";
