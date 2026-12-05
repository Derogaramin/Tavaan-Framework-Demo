<?php

declare(strict_types=1);

namespace Tavaan\Engines\EventStore;

/**
 * قرارداد گزینه‌های موتور Event Store (scaffolding فاز مهاجرت).
 */
interface EventStoreEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
