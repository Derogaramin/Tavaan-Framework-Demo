<?php

declare(strict_types=1);

namespace Tavaan\Engines\Preload;

/**
 * قرارداد گزینه‌های موتور Preload (scaffolding فاز مهاجرت).
 */
interface PreloadEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
