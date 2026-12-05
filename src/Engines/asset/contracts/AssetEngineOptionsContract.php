<?php

declare(strict_types=1);

namespace Tavaan\Engines\Asset;

/**
 * قرارداد گزینه‌های موتور Asset (scaffolding فاز مهاجرت).
 */
interface AssetEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
