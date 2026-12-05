<?php

declare(strict_types=1);

namespace Tavaan\Engines\UrlGenerator;

/**
 * قرارداد گزینه‌های موتور URL Generator (scaffolding فاز مهاجرت).
 */
interface UrlGeneratorEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
