<?php

declare(strict_types=1);

namespace Tavaan\Engines\Translation;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Arr\ArrayEngine;
use Tavaan\Engines\File\FileEngine;
use Tavaan\Exception\Configuration\ConfigInvalid;
use Tavaan\Exception\Infrastructure\PathTraversal;

/**
 * موتور ۹۶ — Translation: ترجمه (phase 1110، localization).
 *
 * نگاشت locale → کلید → متن؛ کلید نقطه‌دار (dot-notation)؛ غیبت = خود کلید
 * (بدون silent crash).
 *
 * CRITICAL (گروه ۷b): interpolation اکنون مقدار را با htmlspecialchars
 * escape می‌کند (ENT_QUOTES، UTF-8) — رفع XSS هنگام رندر خام/echo. پرچم
 * $raw=true برای پارامترهای مورداعتماد (HTML عمدی) فرار از escape را باز می‌گذارد.
 *
 * HIGH: FileEngine تزریق می‌شود؛ loadFromFile فایل‌های ترجمهٔ PHP-array را با
 * PathGuard (رد تزریق مسیر) می‌خواند. transChoice جمع‌بندی (Persian:
 * count==1 → مفرد، وگرنه جمع).
 *
 * وابستگی: engine.file (real DI).
 */
final class TranslationEngine extends AbstractEngine
{
    /** @var array<string, array<string, mixed>> locale → کلید → متن (ممکن است آرایهٔ تودرتو باشد) */
    private array $catalogs = [];

    public function __construct(private readonly FileEngine $file)
    {
    }

    /** بارگذاری دستی آرایهٔ تخت ترجمه برای یک locale. @param array<string, mixed> $translations */
    public function load(string $locale, array $translations): void
    {
        foreach ($translations as $key => $text) {
            $this->catalogs[$locale][$key] = $text;
        }
    }

    /**
     * بارگذاری فایل ترجمهٔ PHP-array از دیسک (PathGuard traversal protection).
     * فایل باید `<?php return [...]` باشد و آرایه برگرداند؛ وگرنه ConfigInvalid.
     * مسیر از FileEngine::safePath حل می‌شود (رد تزریق مسیر `..`)؛ فایل‌های
     * ترجمه توسعه‌دهنده‌نگارنده هستند (Laravel lang convention).
     */
    public function loadFromFile(string $locale, string $relativePath): void
    {
        // safePath ابتدا اجرا می‌شود تا PathTraversal پیش از read پرتاب شود.
        $path = $this->file->safePath($relativePath);
        if (!is_file($path)) {
            \Tavaan\Exception\Infrastructure\FileNotFound::raise('فایل ترجمه یافت نشد — translation file not found: ' . $relativePath, ['path' => $relativePath]);
        }
        $content = (string) file_get_contents($path);
        if (!preg_match('/^\s*<\?php\s+return\s+/i', $content)) {
            ConfigInvalid::raise('قالب ترجمه نامعتبر — translation file must `return [...]`: ' . $relativePath, ['path' => $relativePath]);
        }
        /** @noinspection PhpIncludeInspection — مسیر PathGuard-controlled، فایل توسعه‌دهنده */
        $data = include $path;
        if (!is_array($data)) {
            ConfigInvalid::raise('فایل ترجمه آرایه نیست — translation file not an array: ' . $relativePath, ['path' => $relativePath, 'locale' => $locale]);
        }
        $this->load($locale, $data);
    }

    /**
     * ترجمهٔ کلید با جایگزینی پارامترها.
     *
     * CRITICAL: مقدار هر پارامتر با htmlspecialchars (ENT_QUOTES، UTF-8) escape
     * می‌شود — رفع XSS هنگام echo مستقیم. $raw=true فرار از escape را برای
     * پارامترهای مورداعتماد (HTML عمدی) باز می‌گذارد (defense-in-depth).
     *
     * @param array<string, string|int|float> $replace
     */
    public function trans(string $key, string $locale = 'fa', array $replace = [], bool $raw = false): string
    {
        return $this->interpolate($this->lookup($key, $locale), $replace, $raw);
    }

    /**
     * جمع‌بندی ترجمه.
     * کنوانسیون: کلید با پسوندهای .zero/.one/.other یا کلید تخت با :count.
     * Persian: count==1 → مفرد، وگرنه جمع.
     * @param array<string, string|int|float> $replace
     */
    public function transChoice(string $key, int $count, string $locale = 'fa', array $replace = []): string
    {
        $variant = $count === 1 ? 'one' : 'other';
        $text = $this->lookup($key . '.' . $variant, $locale);
        if ($text === $key . '.' . $variant) {
            // بازگشت به کلید تخت (با :count) یا خود کلید هنگام غیبت کامل.
            $text = $this->lookup($key, $locale);
        }
        $replace['count'] = $count;

        return $this->interpolate($text, $replace, false);
    }

    public function has(string $key, string $locale = 'fa'): bool
    {
        return $this->lookup($key, $locale) !== $key;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.translation',
            version: '0.1.0',
            name: 'Translation',
            persianName: 'ترجمه',
            layer: 1,
            phase: 1110,
            group: 'localization',
            dependsOn: ['engine.file'],
        );
    }

    // --- کمکی (private) ---

    /** جستجوی کلید: ابتدا کلید تخت (flat) در کاتالوگ locale، سپس dotGet تودرتو، سپس fallback fa، سپس خود کلید. */
    private function lookup(string $key, string $locale): string
    {
        foreach ($this->catalogOrder($locale) as $catalogLocale) {
            $catalog = $this->catalogs[$catalogLocale] ?? null;
            if ($catalog === null) {
                continue;
            }
            // اول کلید تخت (flat key با نقطه در نام)؛ سپس پیمایش تودرتو با dotGet.
            if (array_key_exists($key, $catalog) && is_string($catalog[$key])) {
                return $catalog[$key];
            }
            $value = ArrayEngine::dotGet($catalog, $key);
            if (is_string($value)) {
                return $value;
            }
        }

        return $key;
    }

    /** ترتیب کاتالوگ‌ها برای جستجو: locale درخواستی، سپس fallback fa (اگر متفاوت). @return list<string> */
    private function catalogOrder(string $locale): array
    {
        return $locale === 'fa' ? ['fa'] : [$locale, 'fa'];
    }

    /** جایگزینی :placeholder با escape (پیش‌فرض) یا خام ($raw). @param array<string, string|int|float> $replace */
    private function interpolate(string $text, array $replace, bool $raw): string
    {
        foreach ($replace as $search => $value) {
            $replacement = $raw ? (string) $value : htmlspecialchars((string) $value, \ENT_QUOTES, 'UTF-8');
            $text = str_replace(':' . $search, $replacement, $text);
        }

        return $text;
    }
}
