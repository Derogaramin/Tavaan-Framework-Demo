<?php

declare(strict_types=1);

namespace Tavaan\Engines\Json;

/**
 * قرارداد گزینه‌های موتور Array (scaffolding فاز مهاجرت).
 */
interface JsonEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
