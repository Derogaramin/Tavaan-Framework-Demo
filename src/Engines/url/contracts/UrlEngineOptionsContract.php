<?php

declare(strict_types=1);

namespace Tavaan\Engines\Url;

/**
 * قرارداد گزینه‌های موتور URL (scaffolding فاز مهاجرت).
 */
interface UrlEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
