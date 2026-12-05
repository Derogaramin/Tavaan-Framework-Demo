<?php

declare(strict_types=1);

namespace Tavaan\Engines\Translation;

/**
 * قرارداد گزینه‌های موتور Translation (scaffolding فاز مهاجرت).
 */
interface TranslationEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
