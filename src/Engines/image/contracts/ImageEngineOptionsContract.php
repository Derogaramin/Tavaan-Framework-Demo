<?php

declare(strict_types=1);

namespace Tavaan\Engines\Image;

/**
 * قرارداد گزینه‌های موتور Image (scaffolding فاز مهاجرت).
 */
interface ImageEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
