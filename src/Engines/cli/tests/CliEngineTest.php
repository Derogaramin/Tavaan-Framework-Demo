<?php

declare(strict_types=1);

use Tavaan\Engines\Cli\CliArgs;
use Tavaan\Engines\Cli\CliArgument;
use Tavaan\Engines\Cli\CliCommand;
use Tavaan\Engines\Cli\CliEngine;
use Tavaan\Engines\Cli\CliEngineFactory;
use Tavaan\Engines\Cli\Exceptions\CliEngineException;
use Tavaan\Engines\Process\ProcessEngine;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور Cli (موتور ۷۶، گروه ۱۰).
 *
 * پوشش HIGH: منتشر شدن کد خروج گرداننده (int→همان، null→۰، پرتاب→۱)؛ دستور
 * ناشناخته → stderr + کد ۲. MEDIUM: تجزیهٔ آرگومان (--flag/--opt=val/--opt val/
 * مکانی) به CliArgs؛ --help فهرست دستورات؛ shell() به ProcessEngine (آرایه-command،
 * مهار تزریق شل: ورودی '; rm -rf /' به‌عنوان آرگومان تک verbatim می‌رسد). dispatch
 * خالص (بدون exec/shell_exec در کد موتور — grep).
 */

return static function (TestRunner $t): void {
    $mk = static function (): CliEngine {
        return CliEngineFactory::create();
    };

    // کارخانه.
    $t->run('Cli factory بدون ProcessEngine سازنده می‌سازد', function () use ($t, $mk): void {
        $e = $mk();
        $t->assertInstanceOf(CliEngine::class, $e);
        $t->assertSame('engine.cli', $e->manifest()->id);
        $t->assertSame([], $e->manifest()->dependsOn);
        $t->assertNull($e->process());
    });

    // کد خروج منتشر می‌شود.
    $t->run('Cli HIGH exit-code: گرداننده int برمی‌گرداند → همان کد', function () use ($t, $mk): void {
        $e = $mk();
        $e->command('three', static fn (): int => 3);
        $t->assertSame(3, $e->run(['cli', 'three']));
        $e->command('zero', static fn (): int => 0);
        $t->assertSame(0, $e->run(['cli', 'zero']));
        $e->command('nullret', static fn (): null => null);
        $t->assertSame(0, $e->run(['cli', 'nullret']));
    });

    // پرتاب گرداننده → کد ۱.
    $t->run('Cli HIGH exit-code: پرتاب گرداننده → کد ۱ و پیام گرفته می‌شود', function () use ($t, $mk): void {
        $e = $mk();
        $errors = '';
        $e->setError(static function (string $msg) use (&$errors): void { $errors .= $msg; });
        $e->command('boom', static function (): void {
            throw new \RuntimeException('handler failed');
        });
        $t->assertSame(1, $e->run(['cli', 'boom']));
        $t->assertTrue(str_contains($errors, 'handler failed'), 'پیام پرتاب در stderr');
    });

    // دستور ناشناخته → کد ۲ + stderr فهرست.
    $t->run('Cli MEDIUM unknown: کد ۲ و stderr دستورات شناخته‌شده را ذکر می‌کند', function () use ($t, $mk): void {
        $e = $mk();
        $e->command('known', static fn (): int => 0);
        $errors = '';
        $e->setError(static function (string $msg) use (&$errors): void { $errors .= $msg; });
        $t->assertSame(2, $e->run(['cli', 'unknown']));
        $t->assertTrue(str_contains($errors, 'unknown'), 'نام ناشناخته در stderr');
        $t->assertTrue(str_contains($errors, 'known'), 'دستور شناخته‌شده پیشنهاد می‌شود');
    });

    // --help فهرست دستورات.
    $t->run('Cli MEDIUM --help: کد ۰ و فهرست دستورات چاپ می‌شود', function () use ($t, $mk): void {
        $e = $mk();
        $e->command(new CliCommand('migrate', 'اجرای مهاجرت‌ها', static fn (): int => 0));
        $e->command(new CliCommand('seed', 'پرکردن داده', static fn (): int => 0, hidden: true));
        $out = '';
        $e->setOutput(static function (string $msg) use (&$out): void { $out .= $msg; });
        $t->assertSame(0, $e->run(['cli', '--help']));
        $t->assertTrue(str_contains($out, 'migrate'), 'migrate در فهرست');
        $t->assertTrue(str_contains($out, 'اجرای مهاجرت‌ها'), 'توضیحات دوزبانه');
        $t->assertFalse(str_contains($out, 'seed'), 'دستور مخفی در --help نیست');
    });

    // تجزیهٔ آرگومان.
    $t->run('Cli MEDIUM parser: --flag --opt=val --opt val pos1 pos2 → CliArgs', function () use ($t, $mk): void {
        $e = $mk();
        $captured = null;
        $e->command('run', static function (CliArgs $a) use (&$captured): int {
            $captured = $a;

            return 0;
        });
        $e->run(['cli', 'run', '--verbose', '--name=ali', '--lang', 'fa', 'pos1', 'pos2']);
        $t->assertInstanceOf(CliArgs::class, $captured);
        $t->assertTrue($captured->hasFlag('verbose'), 'flag verbose');
        $t->assertSame('ali', $captured->opt('name'), 'opt name=val');
        $t->assertSame('fa', $captured->opt('lang'), 'opt lang val جدا');
        $t->assertSame(['pos1', 'pos2'], $captured->positionals);
        $t->assertSame('pos1', $captured->positional(0));
    });

    // shell() به ProcessEngine واگذار می‌کند و ورودی خطرناک verbatim می‌رسد.
    $t->run('Cli MEDIUM shell(): آرایه-command، ورودی "; rm -rf / verbatim می‌رسد', function () use ($t): void {
        $e = CliEngineFactory::create(new ProcessEngine());
        $evil = '; rm -rf /';
        // PHP_BINARY آرگومان‌ها را echo می‌کند؛ ورودی خطرناک باید verbatim برگردد.
        $php = PHP_BINARY;
        $parts = [$php, '-r', 'fwrite(STDOUT, implode(chr(124), array_slice($argv, 1)));', $evil];
        $r = $e->shell($parts, 10);
        $t->assertSame(0, $r['exit'], 'خروج موفق');
        $t->assertSame($evil, $r['stdout'], 'ورودی خطرنیک verbatim و بدون گسترش');
    });

    // shell() بدون ProcessEngine → استثنا.
    $t->run('Cli MEDIUM shell(): بدون ProcessEngine → CliEngineException', function () use ($t, $mk): void {
        $e = $mk();
        $t->expectException(CliEngineException::class, static function () use ($e): void {
            $e->shell(['echo', 'hi']);
        });
    });

    // CliCommand VO + CliArgument VO.
    $t->run('Cli VOs: CliCommand/CliArgs/CliArgument ساختار درست', function () use ($t): void {
        $cmd = new CliCommand('build', 'ساخت', static fn (): int => 0, ['target' => 'هدف'], false);
        $t->assertSame('build', $cmd->name);
        $t->assertSame('ساخت', $cmd->description);
        $t->assertFalse($cmd->hidden);
        $arg = new CliArgument('flag', 'verbose', true);
        $t->assertSame('flag', $arg->type);
        $args = new CliArgs(['v' => true], ['name' => 'ali'], ['pos']);
        $t->assertTrue($args->hasFlag('v'));
        $t->assertSame('ali', $args->opt('name'));
        $t->assertSame('pos', $args->positional(0));
    });

    // امنیت: بدون exec/shell_exec در کد موتور.
    $t->run('Cli امنیت: بدون exec/shell_exec/system/passthru در موتور (grep)', function () use ($t): void {
        $src = (string) file_get_contents(__DIR__ . '/../src/CliEngine.php');
        $t->assertFalse(str_contains($src, 'exec('), 'نباید exec داشته باشد');
        $t->assertFalse(str_contains($src, 'shell_exec('), 'نباید shell_exec داشته باشد');
        $t->assertFalse(str_contains($src, 'system('), 'نباید system داشته باشد');
        $t->assertFalse(str_contains($src, 'passthru('), 'نباید passthru داشته باشد');
    });
};
