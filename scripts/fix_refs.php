<?php

/**
 * نرمال‌سازی همهٔ ارجاعات FQCN موتورها به شکل کانونیکال جدید.
 *
 * برای هر کلاس موتور مهاجرت‌شده، نقشهٔ className → newFqcn می‌سازد؛ سپس در همهٔ
 * فایل‌های PHP (بیرون refs) هر رخداد Tavaan\Engines\<Segment>\<Class> را به
 * newFqcn کانونیکال بازنویسی می‌کند. این کار ارجاعات کهنه در bin/ و هر جای دیگر
 * (که راه‌انداز دسته‌ای پوشش نداد) را اصلاح می‌کند.
 *
 * مصرف: php scripts/fix_refs.php
 */

declare(strict_types=1);

$root = dirname(__DIR__);
$enginesRoot = "$root/src/Engines";

// ۱) نقسهٔ className → newFqcn از واحدهای مهاجرت‌شده
$map = [];
foreach (glob("$enginesRoot/*", GLOB_ONLYDIR) as $unitDir) {
    foreach (glob("$unitDir/src/*.php") as $f) {
        $cls = basename($f, '.php');
        if (str_ends_with($cls, 'Factory') || str_ends_with($cls, 'Profile')) {
            continue;
        }
        $src = (string) file_get_contents($f);
        if (preg_match('/^namespace\s+([^;]+);/m', $src, $nm)) {
            $map[$cls] = $nm[1] . '\\' . $cls;
        }
    }
}
echo "نقشهٔ کلاس‌ها: " . count($map) . " ورودی\n";

// ۲) پیمایش همهٔ فایل‌های PHP (بیرون refs و vendor)
$changed = 0;
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
foreach ($it as $f) {
    if ($f->getExtension() !== 'php') {
        continue;
    }
    $p = $f->getPathname();
    if (str_contains($p, '/refs/') || str_contains($p, '/vendor/')) {
        continue;
    }
    $content = (string) file_get_contents($p);
    $orig = $content;
    foreach ($map as $cls => $fqcn) {
        // الگو: Tavaan\Engines\<Segment>\<cls> (Segment با حرف بزرگ)
        // هر دو فرم تک‌بک‌اسلش و دوبل‌بک‌اسلش
        $seg = '[A-Z][a-zA-Z0-9]*';
        $pattern1 = '/Tavaan\\\\Engines\\\\' . $seg . '\\\\' . preg_quote($cls, '/') . '/';
        $content = preg_replace_callback($pattern1, static function () use ($fqcn) {
            return $fqcn;
        }, $content);
        $pattern2 = '/Tavaan\\\\\\\\Engines\\\\\\\\' . $seg . '\\\\\\\\' . preg_quote($cls, '/') . '/';
        $content = preg_replace_callback($pattern2, static function () use ($fqcn) {
            return str_replace('\\', '\\\\', $fqcn);
        }, $content);
    }
    if ($content !== $orig) {
        file_put_contents($p, $content);
        $changed++;
    }
}
echo "✓ $changed فایل نرمال‌سازی شد\n";
