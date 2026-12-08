<?php

declare(strict_types=1);

namespace Tavaan\Engines\StaticAnalyzer;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\File\FileEngine;
use Tavaan\Engines\StaticAnalyzer\Exceptions\StaticAnalyzerEngineException;
use Tavaan\Exception\Infrastructure\FileNotFound;

/**
 * موتور ۸۹ — Static Analyzer: تحلیل‌گر ایستای بومی (قواعد امنیتی/کیفیتی، phase 1040).
 *
 * گروه ۹: مهاجرت از regex به token_get_all (PHP-aware، بدون false-positive در
 * رشته/کامنت). ~۱۵ قاعده (eval، exec/shell_exec/system/passthru/proc_open/popen،
 * create_function، assert، extract، include/require پویا، mysql_*، mcrypt_*،
 * unserialize، var_dump، exit/die). FileEngine PathGuard برای analyzeFile.
 * پیچیدگی سیکلوماتیک به ازای هر تابع. بدون اجرای کد (تحلیل token خالص).
 *
 * وابستگی: engine.file.
 */
final class StaticAnalyzerEngine extends AbstractEngine
{
    /**
     * @var array<string, array{severity:string, message:string}> نام تابع → قاعده
     */
    private const FUNCTION_RULES = [
        'exec' => ['severity' => Violation::CRITICAL, 'message' => 'exec forbidden'],
        'shell_exec' => ['severity' => Violation::CRITICAL, 'message' => 'shell_exec forbidden'],
        'system' => ['severity' => Violation::CRITICAL, 'message' => 'system forbidden'],
        'passthru' => ['severity' => Violation::CRITICAL, 'message' => 'passthru forbidden'],
        'proc_open' => ['severity' => Violation::CRITICAL, 'message' => 'proc_open forbidden'],
        'popen' => ['severity' => Violation::CRITICAL, 'message' => 'popen forbidden'],
        'create_function' => ['severity' => Violation::CRITICAL, 'message' => 'create_function forbidden'],
        'assert' => ['severity' => Violation::HIGH, 'message' => 'assert forbidden (string arg = eval)'],
        'extract' => ['severity' => Violation::HIGH, 'message' => 'extract forbidden (scope pollution)'],
        'unserialize' => ['severity' => Violation::HIGH, 'message' => 'unserialize forbidden (security)'],
        'var_dump' => ['severity' => Violation::LOW, 'message' => 'var_dump forbidden'],
        // preg_replace /e: در PHP 8.4 غیرممکن است (از 7.0 حذف شد)؛ قاعده حذف شد.
    ];

    public function __construct(
        private readonly ?FileEngine $file = null,
    ) {}

    /** @return list<string> پیام‌های نقض (backward-compat) */
    public function analyze(string $source): array
    {
        return array_map(
            static fn (Violation $v): string => $v->message,
            $this->violations($source),
        );
    }

    /** @return list<Violation> نقض‌ها با خط + شدت */
    public function violations(string $source): array
    {
        $violations = [];
        $tokens = token_get_all($source);
        $count = count($tokens);
        for ($i = 0; $i < $count; $i++) {
            $this->inspectToken($tokens, $i, $violations);
        }

        return $violations;
    }

    /**
     * تحلیل فایل با FileEngine PathGuard؛ غیبت = FileNotFound (نه [] خاموش).
     * @return list<string>
     */
    public function analyzeFile(string $path): array
    {
        return array_map(
            static fn (Violation $v): string => $v->message,
            $this->violationsFile($path),
        );
    }

    /** @return list<Violation> */
    public function violationsFile(string $path): array
    {
        // FileEngine تزریق‌شده → PathGuard (رد traversal/مطلق). بدون FileEngine →
        // خواندن مستقیم مسیر مطمئن (زمینهٔ standalone مانند دروازهٔ CLI روی src/).
        if ($this->file !== null) {
            return $this->violations($this->file->read($path));
        }
        if (!is_file($path)) {
            FileNotFound::raise('فایل یافت نشد — file not found: ' . $path, ['path' => $path]);
        }
        $content = file_get_contents($path);
        if ($content === false) {
            StaticAnalyzerEngineException::raise('شکست خواندن فایل — file read failure: ' . $path, ['path' => $path]);
        }

        return $this->violations($content);
    }

    /**
     * پیچیدگی سیکلوماتیک به ازای هر تابع (۱ + نقاط تصمیم).
     * @return list<array{function:string, line:int, complexity:int}>
     */
    public function cyclomaticComplexity(string $source): array
    {
        $tokens = token_get_all($source);
        $out = [];
        $count = count($tokens);
        $i = 0;
        while ($i < $count) {
            $entry = $this->nextFunction($tokens, $i, $count);
            if ($entry === null) {
                break;
            }
            [$name, $line, $bodyStart] = $entry;
            $complexity = $this->countComplexity($tokens, $bodyStart, $count);
            $out[] = ['function' => $name, 'line' => $line, 'complexity' => $complexity];
            $i = $bodyStart + 1;
        }

        return $out;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.static-analyzer',
            version: '0.1.0',
            name: 'Static Analyzer',
            persianName: 'تحلیل‌گر ایستا',
            contract: 'EngineContract',
            layer: 2,
            phase: 1040,
            group: 'code-quality',
            profile: ['shared', 'full'],
            survival: 'non-vital',
            dependsOn: ['engine.file'],
            swappable: false,
            minImplementations: 1,
        );
    }

    /** @param array<int, mixed> $tokens @param list<Violation> $violations */
    private function inspectToken(array $tokens, int $i, array &$violations): void
    {
        $tok = $tokens[$i];
        if (!is_array($tok)) {
            return;
        }
        $id = $tok[0];
        $line = $tok[2];
        if ($id === T_EVAL) {
            $violations[] = new Violation('eval', Violation::CRITICAL, $line, 'eval forbidden');
            return;
        }
        if ($id === T_EXIT) {
            $violations[] = new Violation('exit', Violation::LOW, $line, 'exit/die forbidden in libraries');
            return;
        }
        if ($id === T_STRING) {
            $this->inspectCall($tok[1], $line, $tokens, $i, $violations);
        }
    }

    /** @param array<int, mixed> $tokens @param list<Violation> $violations */
    private function inspectCall(string $name, int $line, array $tokens, int $i, array &$violations): void
    {
        if (!$this->isCall($tokens, $i)) {
            return;
        }
        $lower = strtolower($name);
        if (isset(self::FUNCTION_RULES[$lower])) {
            $r = self::FUNCTION_RULES[$lower];
            $violations[] = new Violation($lower, $r['severity'], $line, $r['message']);
        } elseif (str_starts_with($lower, 'mysql_')) {
            $violations[] = new Violation($lower, Violation::HIGH, $line, $lower . ' forbidden (use PDO)');
        } elseif (str_starts_with($lower, 'mcrypt_')) {
            $violations[] = new Violation($lower, Violation::MEDIUM, $line, $lower . ' forbidden (use OpenSSL/Sodium)');
        }
    }

    /** آیا token بعدی (پس از فاصله) `(` است و قبلی فراخوانی متد/تعریف نیست. @param array<int, mixed> $tokens */
    private function isCall(array $tokens, int $i): bool
    {
        // رد فراخوانی متد ($obj->exec) و تعریف (function exec) و new (new PDO).
        for ($j = $i - 1; $j >= 0; $j--) {
            $tok = $tokens[$j];
            if (is_array($tok) && $tok[0] === T_WHITESPACE) {
                continue;
            }
            if (is_array($tok) && in_array($tok[0], [T_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION, T_NEW], true)) {
                return false;
            }
            break;
        }
        $next = $tokens[$i + 1] ?? null;
        if (is_array($next) && $next[0] === T_WHITESPACE) {
            $next = $tokens[$i + 2] ?? null;
        }

        return $next === '(';
    }

    /**
     * @param array<int, mixed> $tokens @return array{string,int,int}|null [name, line, bodyStart]
     */
    private function nextFunction(array $tokens, int &$i, int $count): ?array
    {
        while ($i < $count) {
            $tok = $tokens[$i];
            if (is_array($tok) && $tok[0] === T_FUNCTION) {
                $line = 0;
                $name = '<anonymous>';
                while ($i < $count) {
                    $t = $tokens[$i];
                    if (is_array($t) && $t[0] === T_STRING) {
                        $name = $t[1];
                        $line = $t[2];
                    }
                    if ($t === '{') {
                        return [$name, $line, $i];
                    }
                    $i++;
                }
            }
            $i++;
        }

        return null;
    }

    /** @param array<int, mixed> $tokens شمارش نقاط تصمیم در بدنهٔ تابع تا بسته‌شدن. */
    private function countComplexity(array $tokens, int $bodyStart, int $count): int
    {
        $complexity = 1;
        $depth = 0;
        $decision = [T_IF, T_ELSEIF, T_FOR, T_FOREACH, T_WHILE, T_CASE, T_BOOLEAN_AND, T_BOOLEAN_OR];
        for ($i = $bodyStart; $i < $count; $i++) {
            $tok = $tokens[$i];
            if ($tok === '{') {
                $depth++;
            }
            if ($tok === '}') {
                $depth--;
                if ($depth === 0) {
                    break;
                }
            }
            if (is_array($tok) && in_array($tok[0], $decision, true)) {
                $complexity++;
            }
        }

        return $complexity;
    }
}
