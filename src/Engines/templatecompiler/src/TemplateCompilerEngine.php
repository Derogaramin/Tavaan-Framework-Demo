<?php

declare(strict_types=1);

namespace Tavaan\Engines\TemplateCompiler;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Arr\ArrayEngine;
use Tavaan\Engines\File\FileEngine;

/**
 * موتور ۹۹ — Template Compiler: کامپایل قالب (phase 1140، template).
 *
 * {{ key }} → مقدار escape‌شده (htmlspecialchars ENT_QUOTES، UTF-8)؛
 * {{{ key }}} → خام (عمدی، HTML مورداعتماد)؛ {{ $var }} پشتیبانی نمی‌شود (SSTI-safe).
 *
 * HIGH (گروه ۷b): FileEngine تزریق می‌شود — load/loadAndCompile قالب را از دیسک
 * با PathGuard می‌خوانند. compile/render تفکیک شد؛ CompiledTemplate (VO) با هش
 * کش می‌شود. CRITICAL: کش به‌صورت دادهٔ serialize‌شده ذخیره می‌شود (هرگز فایل
 * PHP قابل include) — ضد تزریق کد/SSTI.
 *
 * FIX: پردازش triple-brace و double-brace در یک پاس با alternation ریجکس (رد
 * پردازش دوبارهٔ نواحی جایگزین‌شده). ریجکس با کلاس کاراکتر محدود (ReDoS-safe).
 *
 * وابستگی: engine.file (real DI).
 */
final class TemplateCompilerEngine extends AbstractEngine
{
    /** @var array<string, CompiledTemplate> کش درون‌حافظه‌ای قالب‌های کامپایل‌شده */
    private array $cache = [];

    /** آخرین خطای ماندگاری کش دیسکی (رصدپذیری؛ کش اختیاری است). */
    private string $cacheWriteError = '';

    public function __construct(private readonly FileEngine $file)
    {
    }

    /** بارگذاری قالب از دیسک با PathGuard (رد تزریق مسیر). */
    public function load(string $relativePath): string
    {
        return $this->file->read($relativePath); // FileNotFound / PathTraversal در اینجا پرتاب می‌شود
    }

    /** بارگذاری + کامپایل قالب از دیسک. */
    public function loadAndCompile(string $relativePath): CompiledTemplate
    {
        return $this->compile($this->load($relativePath));
    }

    /** کامپایل قالب: تولید CompiledTemplate با هش sha1. */
    public function compile(string $template): CompiledTemplate
    {
        $hash = hash('sha1', $template);
        if (isset($this->cache[$hash])) {
            return $this->cache[$hash];
        }
        // واسط در این مرحله قالب خام است؛ پردازش در زمان رندر رخ می‌دهد.
        // (کش دادهٔ serialize‌شدهٔ VO است، نه کد اجرایی.)
        $compiled = new CompiledTemplate($hash, $template);
        $this->persistCache($hash, $compiled);
        $this->cache[$hash] = $compiled;

        return $compiled;
    }

    /**
     * رندر قالب با داده؛ کلیدهای نقطه‌دار (dot-notation) پشتیبانی می‌شوند.
     * پردازش triple-brace (خام) و double-brace (escape) در یک پاس با alternation.
     * @param array<string, mixed> $data
     */
    public function render(CompiledTemplate|string $template, array $data = []): string
    {
        $source = $template instanceof CompiledTemplate ? $template->intermediate : $template;
        // alternation: triple-brace پیش از double-brace تطبیق می‌خورد (اولویت چپ→راست).
        $pattern = '/\{\{\{\s*([a-zA-Z0-9_.]+)\s*\}\}\}|\{\{\s*([a-zA-Z0-9_.]+)\s*\}\}/';

        return preg_replace_callback($pattern, static function (array $m) use ($data): string {
            // گروه ۱ = triple (خام)، گروه ۲ = double (escape).
            if ($m[1] !== '') {
                $value = ArrayEngine::dotGet($data, $m[1]);

                return is_scalar($value) || $value === null ? (string) $value : '';
            }
            $value = ArrayEngine::dotGet($data, $m[2]);

            return htmlspecialchars(is_scalar($value) || $value === null ? (string) $value : '', \ENT_QUOTES, 'UTF-8');
        }, $source) ?? $source;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.template-compiler',
            version: '0.1.0',
            name: 'Template Compiler',
            persianName: 'کامپایلر قالب',
            layer: 2,
            phase: 1140,
            group: 'template',
            dependsOn: ['engine.file'],
        );
    }

    // --- کمکی (private) ---

    /**
     * ماندگاری کش روی دیسک به‌صورت دادهٔ serialize‌شده (نه فایل PHP قابل include).
     * شکست نوشتن (مثلاً ریشهٔ read-only) ثبت و بی‌اثر است — کش دیسکی بهینه‌سازی
     * است، نه الزام؛ کش درون‌حافظه‌ای همواره برقرار است.
     */
    private function persistCache(string $hash, CompiledTemplate $compiled): void
    {
        try {
            $this->file->write('cache/' . $hash . '.bin', serialize($compiled));
            $this->cacheWriteError = '';
        } catch (\Throwable $e) {
            // کش اختیاری است؛ خطا برای رصدپذیری ثبت می‌شود (بدون سکوت کامل).
            $this->cacheWriteError = get_class($e) . ': ' . $e->getMessage();
        }
    }

    /** آخرین خطای ماندگاری کش دیسکی (رصدپذیری؛ خالی = بدون خطا). */
    public function cacheWriteError(): string
    {
        return $this->cacheWriteError;
    }
}
