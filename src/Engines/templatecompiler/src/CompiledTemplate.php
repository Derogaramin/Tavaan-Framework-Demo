<?php

declare(strict_types=1);

namespace Tavaan\Engines\TemplateCompiler;

/**
 * شیء مقدار قالب کامپایل‌شده — تغییرناپذیر.
 *
 * حامل واسط پردازش‌شدهٔ قالب (نه کد اجرایی PHP)؛ هش، یکتایی قالب را برای کش
 * برقرار می‌کند. کش به‌صورت دادهٔ serialize‌شده ذخیره می‌شود (هرگز به‌شکل
 * فایل PHP قابل include) تا از تزریق کد/SSTI جلوگیری شود.
 *
 * موتور ۹۹ — Template Compiler (phase 1140، template).
 */
final readonly class CompiledTemplate
{
    public function __construct(
        public string $hash,
        public string $intermediate,
    ) {
    }

    /**
     * ساخت از روی قالب خام: هش sha1 قالب + واسط پردازش‌شده.
     * واسط در این مرحله تنها قالب خودش است؛ پردازش در زمان رندر رخ می‌دهد.
     */
    public static function fromTemplate(string $template): self
    {
        return new self(hash('sha1', $template), $template);
    }
}
