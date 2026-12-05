<?php

declare(strict_types=1);

namespace Tavaan\Engines\DomainEvent;

/**
 * قرارداد گزینه‌های موتور Domain Event (scaffolding فاز مهاجرت).
 */
interface DomainEventEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
