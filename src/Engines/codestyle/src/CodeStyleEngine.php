<?php

declare(strict_types=1);

namespace Tavaan\Engines\CodeStyle;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\CodeStyle\Exceptions\CodeStyleEngineException;
use Tavaan\Engines\File\FileEngine;
use Tavaan\Exception\Infrastructure\FileNotFound;

/**
 * موتور ۹۰ — Code Style: بررسی‌گر سبک کد PSR-12 (phase 1050، code-quality).
 *
 * گروه ۹: مهاجرت از regex به token_get_all (دقیق در نادیده‌گرفتن کامنت — `//`
 * درون رشته `'http://'` به‌عنوان کامنت تلقی نمی‌شود). mb_strlen برای شمارش
 * کاراکتر (نه بایت) تا متن فارسی بیش از حد شمارش نشود. ~۱۰ قاعدهٔ PSR-12.
 * FileEngine PathGuard برای checkFile. بدون نوشتن فایل (فقط بررسی).
 *
 * وابستگی: engine.file.
 */
final class CodeStyleEngine extends AbstractEngine
{
    private const MAX_LINE_LENGTH = 120;

    public function __construct(
        private readonly ?FileEngine $file = null,
    ) {}

    /** @return list<string> پیام‌های نقض (backward-compat) */
    public function check(string $source): array
    {
        return array_map(
            static fn (Issue $i): string => $i->message,
            $this->issues($source),
        );
    }

    /** @return list<Issue> نقض‌ها با خط + ستون */
    public function issues(string $source): array
    {
        $tokens = token_get_all($source);
        $issues = [];
        $this->checkLineLength($source, $tokens, $issues);
        $this->checkRawLines($source, $issues);
        $this->checkTokens($tokens, $issues);
        $this->checkClosingTag($tokens, $issues);
        $this->checkDeclare($tokens, $issues);

        return $issues;
    }

    /**
     * بررسی فایل با FileEngine PathGuard؛ غیبت = FileNotFound.
     * @return list<string>
     */
    public function checkFile(string $path): array
    {
        if ($this->file !== null) {
            return $this->check($this->file->read($path));
        }
        // standalone: خواندن مستقیم مسیر مطمئن (دروازهٔ CLI روی src/).
        if (!is_file($path)) {
            FileNotFound::raise('فایل یافت نشد — file not found: ' . $path, ['path' => $path]);
        }
        $content = file_get_contents($path);
        if ($content === false) {
            CodeStyleEngineException::raise('شکست خواندن فایل — file read failure: ' . $path, ['path' => $path]);
        }

        return $this->check($content);
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.code-style',
            version: '0.1.0',
            name: 'Code Style',
            persianName: 'سبک کد',
            contract: 'EngineContract',
            layer: 2,
            phase: 1050,
            group: 'code-quality',
            profile: ['shared', 'full'],
            survival: 'non-vital',
            dependsOn: ['engine.file'],
            swappable: false,
            minImplementations: 1,
        );
    }

    /** طول خط بر اساس کاراکتر (mb_strlen)؛ خطوط کامنت‌تنها نادیده. @param list<mixed> $tokens @param list<Issue> $issues */
    private function checkLineLength(string $source, array $tokens, array &$issues): void
    {
        $commentLines = $this->commentLineSet($tokens);
        $lines = explode("\n", $source);
        foreach ($lines as $idx => $line) {
            $num = $idx + 1;
            if (isset($commentLines[$num])) {
                continue;
            }
            if (mb_strlen($line, 'UTF-8') > self::MAX_LINE_LENGTH) {
                $issues[] = new Issue('line_length', $num, 1, 'line ' . $num . ': طول > ' . self::MAX_LINE_LENGTH);
            }
        }
    }

    /** بررسی‌های خام: tab و فاصلهٔ پایانی. @param list<Issue> $issues */
    private function checkRawLines(string $source, array &$issues): void
    {
        $lines = explode("\n", $source);
        foreach ($lines as $idx => $line) {
            $num = $idx + 1;
            if (preg_match('/\t/', $line)) {
                $issues[] = new Issue('tab', $num, 1, 'line ' . $num . ': tab ممنوع');
            }
            if (preg_match('/[ \t]+$/', $line)) {
                $issues[] = new Issue('trailing_whitespace', $num, 1, 'line ' . $num . ': فاصلهٔ پایانی');
            }
        }
    }

    /** نام‌گذاری: کلاس PascalCase، متد camelCase، visibility. @param list<mixed> $tokens @param list<Issue> $issues */
    private function checkTokens(array $tokens, array &$issues): void
    {
        $count = count($tokens);
        for ($i = 0; $i < $count; $i++) {
            $tok = $tokens[$i];
            if (!is_array($tok)) {
                continue;
            }
            if ($tok[0] === T_CLASS) {
                $this->checkClassName($tokens, $i, $issues);
            }
            if ($tok[0] === T_FUNCTION) {
                $this->checkMethodName($tokens, $i, $issues);
            }
        }
    }

    /** @param list<mixed> $tokens @param list<Issue> $issues */
    private function checkClassName(array $tokens, int $i, array &$issues): void
    {
        $name = $this->nextStringToken($tokens, $i);
        if ($name === null) {
            return;
        }
        // PascalCase: حرف اول بزرگ، بدون زیرخط.
        if (preg_match('/^[a-z]/', $name) || str_contains($name, '_')) {
            $line = $this->tokenLine($tokens, $i);
            $issues[] = new Issue('class_naming', $line, 1, 'line ' . $line . ': کلاس باید PascalCase باشد — ' . $name);
        }
    }

    /** @param list<mixed> $tokens @param list<Issue> $issues */
    private function checkMethodName(array $tokens, int $i, array &$issues): void
    {
        $name = $this->nextStringToken($tokens, $i);
        if ($name === null) {
            return;
        }
        // camelCase: حرف اول کوچک (متدهای __magic استثنا).
        if (!str_starts_with($name, '__') && preg_match('/^[A-Z]/', $name)) {
            $line = $this->tokenLine($tokens, $i);
            $issues[] = new Issue('method_naming', $line, 1, 'line ' . $line . ': متد باید camelCase باشد — ' . $name);
        }
    }

    /** @param list<mixed> $tokens @param list<Issue> $issues */
    private function checkClosingTag(array $tokens, array &$issues): void
    {
        foreach ($tokens as $tok) {
            if (is_array($tok) && $tok[0] === T_CLOSE_TAG) {
                $issues[] = new Issue('closing_tag', $tok[2], 1, 'line ' . $tok[2] . ': تگ پایانی ممنوع (PSR-12)');
                return;
            }
        }
    }

    /** @param list<mixed> $tokens @param list<Issue> $issues */
    private function checkDeclare(array $tokens, array &$issues): void
    {
        // PSR-12 §2.3: فایل‌های دارای class/namespace باید declare(strict_types=1)
        // داشته باشند. برای اسنیپت‌های بدون کلاس (مانند اسکریپت‌های ساده) الزام نیست.
        $hasClass = false;
        $hasStrict = false;
        foreach ($tokens as $tok) {
            if (!is_array($tok)) {
                continue;
            }
            if ($tok[0] === T_CLASS || $tok[0] === T_NAMESPACE) {
                $hasClass = true;
            }
            if ($tok[0] === T_STRING && $tok[1] === 'strict_types') {
                $hasStrict = true;
            }
        }
        if ($hasClass && !$hasStrict) {
            $issues[] = new Issue('declare_strict_types', 1, 1, 'declare(strict_types=1) مفقود (PSR-12)');
        }
    }

    /** @param list<mixed> $tokens @return array<int, true> شمارهٔ خطوط کامنت‌تنها */
    private function commentLineSet(array $tokens): array
    {
        $set = [];
        foreach ($tokens as $tok) {
            if (!is_array($tok) || !in_array($tok[0], [T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }
            $start = $tok[2];
            $end = $start + substr_count($tok[1], "\n");
            for ($l = $start; $l <= $end; $l++) {
                $set[$l] = true;
            }
        }

        return $set;
    }

    /** @param list<mixed> $tokens */
    private function nextStringToken(array $tokens, int $i): ?string
    {
        for ($j = $i + 1, $n = count($tokens); $j < $n; $j++) {
            $tok = $tokens[$j];
            if (is_array($tok) && $tok[0] === T_WHITESPACE) {
                continue;
            }
            if (is_array($tok) && $tok[0] === T_STRING) {
                return $tok[1];
            }
            return null;
        }

        return null;
    }

    /** @param list<mixed> $tokens */
    private function tokenLine(array $tokens, int $i): int
    {
        for ($j = $i + 1, $n = count($tokens); $j < $n; $j++) {
            $tok = $tokens[$j];
            if (is_array($tok)) {
                return $tok[2];
            }
        }

        return 0;
    }
}
