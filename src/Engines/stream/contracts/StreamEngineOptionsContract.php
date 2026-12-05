<?php

declare(strict_types=1);

namespace Tavaan\Engines\Stream;

/**
 * قرارداد گزینه‌های موتور Stream (scaffolding فاز مهاجرت).
 */
interface StreamEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
