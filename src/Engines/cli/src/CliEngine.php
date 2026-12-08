<?php

declare(strict_types=1);

namespace Tavaan\Engines\Cli;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Cli\Exceptions\CliEngineException;
use Tavaan\Engines\Process\ProcessEngine;

/**
 * موتور ۷۶ — CLI: خط فرمان بومی با ثبت و اجرای دستورات (phase 750، server).
 *
 * HIGH: کد خروج گرداننده منتشر می‌شود (int → همان، null → ۰، پرتاب → ۱).
 * MEDIUM: تجزیهٔ آرگومان (--flag/--opt=val/--opt val/مکانی) به CliArgs تایپ‌شده؛
 * --help/-h فهرست دستورات؛ دستور ناشناخته → stderr + کد ۲. shell() به
 * ProcessEngine (آرایه-command، مهار تزریق شل) واگذار می‌شود. dispatch خالص
 * (بدون exec/shell_exec). وابستگی: ProcessEngine اختیاری (shell بدون آن استثنا).
 */
final class CliEngine extends AbstractEngine
{
    /** @var array<string, CliCommand> */
    private array $commands = [];

    private ?\Closure $stdout = null;

    private ?\Closure $stderr = null;

    public function __construct(private readonly ?ProcessEngine $process = null)
    {
    }

    /** تزریق سینک خروجی (برای آزمون قطعی). */
    public function setOutput(callable $sink): void
    {
        $this->stdout = $sink(...);
    }

    /** تزریق سینک خطا (برای آزمون قطعی). */
    public function setError(callable $sink): void
    {
        $this->stderr = $sink(...);
    }

    /** ثبت دستور: BC با (string,callable) یا با CliCommand VO. */
    public function command(string|CliCommand $name, ?callable $handler = null): void
    {
        if ($name instanceof CliCommand) {
            $this->commands[$name->name] = $name;

            return;
        }
        $this->commands[$name] = new CliCommand($name, '', $handler ?? static fn (): int => 0);
    }

    /** @return list<string> */
    public function commands(): array
    {
        return array_keys($this->commands);
    }

    /** @param array<int,string> $argv */
    public function run(array $argv): int
    {
        $name = $argv[1] ?? '';
        if ($name === '--help' || $name === '-h') {
            $this->printHelp(to: $this->stdoutSink());

            return 0;
        }
        if ($name === '' || !isset($this->commands[$name])) {
            $this->printUnknown($name);

            return 2;
        }
        $cmd = $this->commands[$name];
        $args = $this->parse(array_slice($argv, 2));
        try {
            $result = ($cmd->handler)($args);

            return is_int($result) ? $result : 0;
        } catch (\Throwable $e) {
            $this->err($e->getMessage());

            return 1;
        }
    }

    /** تجزیهٔ argv به CliArgs. @param list<string> $tokens */
    public function parse(array $tokens): CliArgs
    {
        $flags = [];
        $opts = [];
        $positionals = [];
        $parsed = [];
        $count = count($tokens);
        for ($i = 0; $i < $count; $i++) {
            $tok = $tokens[$i];
            if (str_starts_with($tok, '--')) {
                $body = substr($tok, 2);
                $eq = strpos($body, '=');
                if ($eq !== false) {
                    $key = substr($body, 0, $eq);
                    $val = substr($body, $eq + 1);
                    $opts[$key] = $val;
                    $parsed[] = new CliArgument('opt', $key, $val);
                    continue;
                }
                // --opt val یا --flag
                $next = $tokens[$i + 1] ?? '';
                if ($next !== '' && !str_starts_with($next, '-') && !isset($flags[$body])) {
                    $opts[$body] = $next;
                    $parsed[] = new CliArgument('opt', $body, $next);
                    $i++;
                    continue;
                }
                $flags[$body] = true;
                $parsed[] = new CliArgument('flag', $body, true);
                continue;
            }
            $positionals[] = $tok;
            $parsed[] = new CliArgument('positional', (string) count($positionals), $tok);
        }

        return new CliArgs($flags, $opts, $positionals, $parsed);
    }

    /** اجرای زیرفرمان با ProcessEngine (آرایه-command، بدون shell). @param list<string> $parts */
    public function shell(array $parts, ?int $timeout = null): array
    {
        if ($this->process === null) {
            CliEngineException::raise('ProcessEngine تزریق نشده — shell unavailable without ProcessEngine', ['argc' => count($parts)]);
        }

        return $this->process->run($parts, null, $timeout ?? 30);
    }

    public function process(): ?ProcessEngine
    {
        return $this->process;
    }

    private function printHelp(callable $to): void
    {
        $to("Tavaan CLI — دستورات:\n");
        foreach ($this->commands as $cmd) {
            if ($cmd->hidden) {
                continue;
            }
            $desc = $cmd->description !== '' ? ' — ' . $cmd->description : '';
            $to(sprintf("  %s%s\n", $cmd->name, $desc));
        }
    }

    private function printUnknown(string $name): void
    {
        $sink = $this->stderrSink();
        $sink(sprintf("دستور ناشناخته: %s\n", $name === '' ? '(هیچ)' : $name));
        $sink("دستورات شناخته‌شده: " . implode(', ', $this->commands()) . "\n");
    }

    private function err(string $message): void
    {
        $this->stderrSink()($message . "\n");
    }

    private function stderrSink(): \Closure
    {
        if ($this->stderr !== null) {
            return $this->stderr;
        }
        $stream = fopen('php://stderr', 'wb');

        return $this->stderr = static function (string $text) use ($stream): void {
            fwrite($stream, $text);
        };
    }

    private function stdoutSink(): \Closure
    {
        if ($this->stdout !== null) {
            return $this->stdout;
        }
        $stream = fopen('php://stdout', 'wb');

        return $this->stdout = static function (string $text) use ($stream): void {
            fwrite($stream, $text);
        };
    }

    protected function isHealthyCheck(): bool
    {
        return true;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.cli',
            version: '0.1.0',
            name: 'CLI',
            persianName: 'خط فرمان',
            contract: 'EngineContract',
            layer: 2,
            phase: 750,
            group: 'server',
            profile: ['shared', 'full'],
            survival: 'vital',
            dependsOn: [],
            swappable: false,
            minImplementations: 1,
        );
    }
}
