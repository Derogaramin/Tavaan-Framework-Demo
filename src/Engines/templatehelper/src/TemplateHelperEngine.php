<?php

declare(strict_types=1);

namespace Tavaan\Engines\TemplateHelper;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Asset\AssetEngine;
use Tavaan\Engines\Csrf\CsrfEngine;
use Tavaan\Engines\Str\StringEngine;
use Tavaan\Engines\Translation\TranslationEngine;
use Tavaan\Engines\UrlGenerator\UrlGeneratorEngine;

/**
 * موتور ۱۰۰ — Template Helper: دستیاران قالب (phase 1150، template).
 *
 * HIGH (گروه ۷b): CsrfEngine تزریق می‌شود — csrfField() به Csrf::field() واگذار
 * می‌شود (نام صحیح _csrf_token + توکن واقعی). تکرار جعلی CSRF (useCsrfToken/
 * $csrfToken) حذف شد. helper‌های url/asset/trans/method_field/old به موتورهای
 * واقعی واگذار می‌شوند. e() حفظ شد (htmlspecialchars ENT_QUOTES، UTF-8).
 *
 * وابستگی: engine.csrf (real DI) + engine.url-generator + engine.asset +
 * engine.translation (هرگاه helper متناظر استفاده شود؛ اختیاری‌اند).
 */
final class TemplateHelperEngine extends AbstractEngine
{
    /** @var array<string, mixed> دادهٔ ورودی قبلی برای old() */
    private array $old = [];

    public function __construct(
        private readonly CsrfEngine $csrf,
        private readonly ?UrlGeneratorEngine $url = null,
        private readonly ?AssetEngine $asset = null,
        private readonly ?TranslationEngine $translation = null,
    ) {
    }

    /** escape امن HTML (htmlspecialchars ENT_QUOTES، UTF-8). */
    public function e(string $value): string
    {
        return htmlspecialchars($value, \ENT_QUOTES, 'UTF-8');
    }

    /** فیلد مخفی CSRF با نام صحیح _csrf_token + توکن واقعی (واگذاری به Csrf). */
    public function csrfField(): string
    {
        return $this->csrf->field();
    }

    /** نشانی مسیر نام‌دار (واگذاری به UrlGenerator). @param array<string, string|int> $params */
    public function url(string $name, array $params = []): string
    {
        if ($this->url === null) {
            \Tavaan\Exception\Configuration\ConfigInvalid::raise('helper url نیاز به UrlGenerator دارد — not injected', ['route' => $name]);
        }

        return $this->url->route($name, $params);
    }

    /** نشانی دارایی نسخه‌دار (واگذاری به Asset). */
    public function asset(string $path): string
    {
        if ($this->asset === null) {
            \Tavaan\Exception\Configuration\ConfigInvalid::raise('helper asset نیاز به AssetEngine دارد — not injected', ['path' => $path]);
        }

        return $this->asset->url($path);
    }

    /** ترجمهٔ کلید با escape پارامترها (واگذاری به Translation؛ XSS فرار در موتور). @param array<string, string|int|float> $replace */
    public function trans(string $key, array $replace = [], string $locale = 'fa'): string
    {
        if ($this->translation === null) {
            \Tavaan\Exception\Configuration\ConfigInvalid::raise('helper trans نیاز به TranslationEngine دارد — not injected', ['key' => $key]);
        }

        return $this->translation->trans($key, $locale, $replace);
    }

    /** فیلد _method spoofing برای PUT/PATCH/DELETE. */
    public function method_field(string $method): string
    {
        return '<input type="hidden" name="_method" value="'
            . htmlspecialchars(strtoupper($method), \ENT_QUOTES, 'UTF-8') . '">';
    }

    /** تنظیم دادهٔ ورودی قبلی (fluent) برای old(). @param array<string, mixed> $oldInput */
    public function setOld(array $oldInput): self
    {
        $this->old = $oldInput;

        return $this;
    }

    /** مقدار ورودی قبلی فیلد (repopulation) یا پیش‌فرض. */
    public function old(string $name, ?string $default = null): ?string
    {
        if (array_key_exists($name, $this->old)) {
            $value = $this->old[$name];

            return is_string($value) ? $value : (string) $value;
        }

        return $default;
    }

    /** ارقام فارسی (واگذاری استاتیک به StringEngine). */
    public function persianDigits(string|int $value): string
    {
        return StringEngine::toPersianDigits((string) $value);
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.template-helper',
            version: '0.1.0',
            name: 'Template Helper',
            persianName: 'دستیار قالب',
            layer: 2,
            phase: 1150,
            group: 'template',
            dependsOn: ['engine.csrf', 'engine.url-generator', 'engine.asset', 'engine.translation'],
        );
    }
}
