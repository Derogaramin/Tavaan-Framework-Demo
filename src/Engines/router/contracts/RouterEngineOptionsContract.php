<?php

declare(strict_types=1);

namespace Tavaan\Engines\Router;

/**
 * قرارداد گزینه‌های موتور Router (scaffolding فاز مهاجرت).
 */
interface RouterEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
