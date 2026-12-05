<?php

declare(strict_types=1);

namespace Tavaan\Engines\TemplateCompiler;

/**
 * قرارداد گزینه‌های موتور Template Compiler (scaffolding فاز مهاجرت).
 */
interface TemplateCompilerEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
