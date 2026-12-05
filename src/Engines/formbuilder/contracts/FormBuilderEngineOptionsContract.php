<?php

declare(strict_types=1);

namespace Tavaan\Engines\FormBuilder;

/**
 * قرارداد گزینه‌های موتور Form Builder (scaffolding فاز مهاجرت).
 */
interface FormBuilderEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
