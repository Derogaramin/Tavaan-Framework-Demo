#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * میزبان CLI بومی Tavaan — موتور ۷۶ (CLI).
 *
 * دستورات:
 *   version   — نسخهٔ چارچوب
 *   engines   — شمارش موتورهای فعال در پشتهٔ کامل
 *   gate      — دروازهٔ CI بومی (Static Analyzer + Deprecation Guard روی src/)
 *   help      — راهنما
 *
 * مصرف: php bin/tavaan.php <command>
 */
require __DIR__ . '/../bootstrap.php';
require __DIR__ . '/../tests/StackFactory.php';

use Tavaan\Engines\DeprecationGuard\DeprecationGuardEngine;
use Tavaan\Engines\StaticAnalyzer\StaticAnalyzerEngine;
use Tavaan\Engines\Cli\CliEngine;
use Tavaan\Kernel\Boot;

$cli = new CliEngine();
$gateExit = 0;

$cli->command('version', static function (): void {
    $v = json_decode((string) file_get_contents(dirname(__DIR__) . '/version.json'), true, 512, JSON_THROW_ON_ERROR);
    fwrite(STDOUT, 'Tavaan ' . $v['version'] . ' — ' . ($v['persian_name'] ?? '') . "\n");
});

$cli->command('engines', static function (): void {
    $stack = tavaanTestStack();
    $boot = new Boot($stack);
    $boot->boot();
    fwrite(STDOUT, "موتورهای فعال در پشتهٔ کامل: " . count($stack) . "\n");
    $boot->shutdown();
});

$cli->command('gate', static function () use (&$gateExit): void {
    $root = dirname(__DIR__) . '/src';
    $sa = new StaticAnalyzerEngine();
    $dg = new DeprecationGuardEngine();
    $saV = 0;
    $dgV = 0;
    $files = 0;
    // ProcessEngine فراهم‌کنندهٔ امن proc_open است (هدف موتور)؛ معاف از خود-دروازه.
    $exempt = ['src/Engines/process/src/ProcessEngine.php'];
    $rii = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS));
    foreach ($rii as $f) {
        if ($f->getExtension() !== 'php') {
            continue;
        }
        ++$files;
        $p = $f->getPathname();
        $rel = str_replace(dirname(__DIR__) . '/', '', $p);
        if (in_array($rel, $exempt, true)) {
            continue;
        }
        $saV += count($sa->analyzeFile($p));
        $dgV += count($dg->scanFile($p));
    }
    fwrite(STDOUT, "دروازهٔ CI بومی Tavaan — فایل‌های اسکن‌شده: {$files}\n");
    fwrite(STDOUT, "static_analyzer={$saV} deprecation={$dgV}\n");
    fwrite(STDOUT, "نکته: تست‌های واحد/یکپارچه به‌طور جداگانه با `php bin/test.php` اجرا می‌شوند.\n");
    if ($saV > 0 || $dgV > 0) {
        $gateExit = 1;
    }
});

$cli->command('help', static function (): void {
    fwrite(STDOUT, "tavaan version|engines|gate|make:engine|make:plugin|make:module|make:service|make:theme|make:kit <name>|help\n");
});

// ساختار جدید.md، گام ۱۲ — CLI سازندهٔ واحد چندفایلی
$makeKinds = ['engine', 'plugin', 'module', 'service', 'theme', 'kit'];
foreach ($makeKinds as $kind) {
    $cli->command("make:$kind", static function (array $args) use ($kind): void {
        $name = $args[0] ?? '';
        $exit = \Tavaan\Core\Support\Scaffolder::create($kind, $name);
        if ($exit !== 0) {
            fwrite(STDERR, "مصرف: php bin/tavaan.php make:$kind <name>\n");
        }
    });
}

$exit = $cli->run($argv);
exit($exit !== 0 ? $exit : $gateExit);
