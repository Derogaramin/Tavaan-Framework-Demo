<?php

declare(strict_types=1);

namespace Tavaan\Engines\Localization;

/**
 * قرارداد گزینه‌های موتور Localization (scaffolding فاز مهاجرت).
 */
interface LocalizationEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
