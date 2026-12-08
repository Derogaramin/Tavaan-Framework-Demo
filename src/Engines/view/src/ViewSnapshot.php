<?php

declare(strict_types=1);

namespace Tavaan\Engines\View;

use Tavaan\Engines\TemplateCompiler\TemplateCompilerEngine;

/**
 * شیء مقدار رندر معوق — تغییرناپذیر.
 *
 * نمای ثبت‌شده را به‌همراه داده و کامپایلر نگه می‌دارد و رندر را به تعویق
 * می‌اندازد تا زمانی که render() فراخوانده شود. دادهٔ مشترک (share) در زمان
 * render با دادهٔ اختصاصی ادغام می‌شود.
 *
 * موتور ۴۲ — View (phase 540، presentation).
 */
final readonly class ViewSnapshot
{
    /**
     * @param string $name نام نما
     * @param array<string, mixed> $data دادهٔ اختصاصی نما
     * @param array<string, mixed> $shared دادهٔ مشترک (هر رندر)
     * @param TemplateCompilerEngine $compiler کامپایلر قالب
     */
    public function __construct(
        public string $name,
        public array $data,
        public array $shared,
        public TemplateCompilerEngine $compiler,
        /** @var array<string, string> نام نما → قالب */
        public array $views,
    ) {
    }

    /**
     * رندر نهایی: قالب نما با ادغام دادهٔ مشترک + اختصاصی.
     * نمای غایب → ViewNotFound (PathGuard غیرمرتبط؛ نما درون‌حافظه‌ای).
     */
    public function render(): string
    {
        if (!isset($this->views[$this->name])) {
            \Tavaan\Exception\Theme\ViewNotFound::raise(
                'نما یافت نشد — view not found: ' . $this->name,
                ['view' => $this->name],
            );
        }

        return $this->compiler->render($this->views[$this->name], [...$this->shared, ...$this->data]);
    }
}
