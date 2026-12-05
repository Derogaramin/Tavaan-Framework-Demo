<?php

declare(strict_types=1);

namespace Tavaan\Engines\TemplateHelper;

/**
 * قرارداد گزینه‌های موتور Template Helper (scaffolding فاز مهاجرت).
 */
interface TemplateHelperEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
