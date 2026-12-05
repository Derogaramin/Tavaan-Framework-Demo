<?php

declare(strict_types=1);

namespace Tavaan\Engines\EventBus;

/**
 * قرارداد گزینه‌های موتور Event Bus (scaffolding فاز مهاجرت).
 */
interface EventBusEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
