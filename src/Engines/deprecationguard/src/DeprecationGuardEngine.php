<?php

declare(strict_types=1);

namespace Tavaan\Engines\DeprecationGuard;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Config;
use Tavaan\Engines\DeprecationGuard\Exceptions\DeprecationGuardEngineException;
use Tavaan\Engines\File\FileEngine;
use Tavaan\Exception\Infrastructure\FileNotFound;

/**
 * موتور ۹۱ — Deprecation Guard: رد فراخوانی توابع منسوخ‌شده (phase 1060).
 *
 * گروه ۹: مهاجرت از regex به token_get_all (بدون false-positive در رشته/کامنت).
 * @deprecated annotation از T_DOC_COMMENT شناسایی می‌شود (`@deprecated` + `@see`
 * جایگزین). PHP-version-aware: تنها ورودی‌های کاتالوگ با `deprecatedIn <=
 * PHP_VERSION_ID` پرچم می‌خورند. FileEngine PathGuard برای scanFile. ~۲۰ builtin.
 *
 * وابستگی: engine.file.
 */
final class DeprecationGuardEngine extends AbstractEngine
{
    /** @var array<string, array{alternative:string, deprecatedIn:?string}> */
    private array $deprecated = [];

    public function __construct(
        private readonly ?FileEngine $file = null,
        private readonly ?Config $config = null,
    ) {
        foreach (DeprecationCatalog::defaults() as $entry) {
            $this->deprecated[$entry['fn']] = [
                'alternative' => $entry['alternative'],
                'deprecatedIn' => $entry['deprecatedIn'],
            ];
        }
    }

    /** افزودن ورودی منسوخ‌شدهٔ دلخواه. */
    public function add(string $fn, string $alternative, ?string $deprecatedIn = null): void
    {
        $this->deprecated[$fn] = ['alternative' => $alternative, 'deprecatedIn' => $deprecatedIn];
    }

    /** @return list<string> پیام‌های منسوخی builtin (backward-compat؛ @deprecated annotation را شامل نمی‌شود) */
    public function scan(string $source): array
    {
        $builtins = array_filter(
            $this->deprecations($source),
            static fn (Deprecation $d): bool => $d->source === 'builtin',
        );

        return array_map(
            static fn (Deprecation $d): string => $d->fn . ' (deprecated: ' . $d->alternative . ')',
            array_values($builtins),
        );
    }

    /** @return list<Deprecation> منسوخی‌های builtin + @deprecated annotation با خط + source + phpVersion */
    public function deprecations(string $source): array
    {
        $tokens = token_get_all($source);
        $found = [];
        $this->scanBuiltinCalls($tokens, $found);
        $this->scanAnnotations($tokens, $found);

        return $found;
    }

    /**
     * اسکن فایل با FileEngine PathGuard؛ غیبت = FileNotFound. تنها builtin را برمی‌گرداند.
     * @return list<string>
     */
    public function scanFile(string $path): array
    {
        if ($this->file !== null) {
            return $this->scan($this->file->read($path));
        }
        // standalone: خواندن مستقیم مسیر مطمئن (دروازهٔ CLI روی src/).
        if (!is_file($path)) {
            FileNotFound::raise('فایل یافت نشد — file not found: ' . $path, ['path' => $path]);
        }
        $content = file_get_contents($path);
        if ($content === false) {
            DeprecationGuardEngineException::raise('شکست خواندن فایل — file read failure: ' . $path, ['path' => $path]);
        }

        return $this->scan($content);
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.deprecation-guard',
            version: '0.1.0',
            name: 'Deprecation Guard',
            persianName: 'محافظ منسوخی',
            contract: 'EngineContract',
            layer: 2,
            phase: 1060,
            group: 'code-quality',
            profile: ['shared', 'full'],
            survival: 'non-vital',
            dependsOn: ['engine.file'],
            swappable: false,
            minImplementations: 1,
        );
    }

    /** @param list<mixed> $tokens @param list<Deprecation> $found */
    private function scanBuiltinCalls(array $tokens, array &$found): void
    {
        $count = count($tokens);
        for ($i = 0; $i < $count; $i++) {
            $tok = $tokens[$i];
            if (!is_array($tok) || $tok[0] !== T_STRING) {
                continue;
            }
            $lower = strtolower($tok[1]);
            if (!isset($this->deprecated[$lower])) {
                continue;
            }
            if (!$this->isCall($tokens, $i)) {
                continue;
            }
            $entry = $this->deprecated[$lower];
            if (!$this->isDeprecatedInCurrent($entry['deprecatedIn'])) {
                continue; // version-aware: هنوز منسوخ نشده در این نسخهٔ PHP
            }
            $found[] = new Deprecation(
                fn: $lower,
                line: $tok[2],
                alternative: $entry['alternative'],
                source: 'builtin',
                phpVersion: $entry['deprecatedIn'],
            );
        }
    }

    /** @param list<mixed> $tokens @param list<Deprecation> $found */
    private function scanAnnotations(array $tokens, array &$found): void
    {
        $count = count($tokens);
        for ($i = 0; $i < $count; $i++) {
            $tok = $tokens[$i];
            if (!is_array($tok) || $tok[0] !== T_DOC_COMMENT) {
                continue;
            }
            if (!preg_match('/@deprecated\b/', $tok[1])) {
                continue;
            }
            $alternative = '';
            if (preg_match('/@see\s+(\S+)/', $tok[1], $m)) {
                $alternative = $m[1];
            }
            // نام تابع/کلاس بعدی پس از doc comment.
            $name = $this->nextDeclarationName($tokens, $i, $count);
            if ($name !== null) {
                $found[] = new Deprecation($name, $tok[2], $alternative, 'annotation', null);
            }
        }
    }

    /** @param list<mixed> $tokens */
    private function isCall(array $tokens, int $i): bool
    {
        $next = $tokens[$i + 1] ?? null;
        if (is_array($next) && $next[0] === T_WHITESPACE) {
            $next = $tokens[$i + 2] ?? null;
        }

        return $next === '(';
    }

    /** آیا تابع در نسخهٔ جاری PHP منسوخ است؟ deprecatedIn <= PHP_VERSION_ID. */
    private function isDeprecatedInCurrent(?string $deprecatedIn): bool
    {
        if ($deprecatedIn === null) {
            return true; // بدون نسخه → همیشه پرچم
        }
        $id = $this->versionToId($deprecatedIn);

        return $id <= PHP_VERSION_ID;
    }

    private function versionToId(string $version): int
    {
        $parts = explode('.', $version);
        $major = (int) ($parts[0] ?? 0);
        $minor = (int) ($parts[1] ?? 0);

        return $major * 10000 + $minor * 100;
    }

    /** @param list<mixed> $tokens */
    private function nextDeclarationName(array $tokens, int $i, int $count): ?string
    {
        for ($j = $i + 1; $j < $count; $j++) {
            $tok = $tokens[$j];
            if (!is_array($tok)) {
                continue;
            }
            if (in_array($tok[0], [T_FUNCTION, T_CLASS, T_INTERFACE, T_TRAIT], true)) {
                return $this->readNameAfter($tokens, $j, $count);
            }
        }

        return null;
    }

    /** @param list<mixed> $tokens */
    private function readNameAfter(array $tokens, int $i, int $count): ?string
    {
        for ($j = $i + 1; $j < $count; $j++) {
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
}
