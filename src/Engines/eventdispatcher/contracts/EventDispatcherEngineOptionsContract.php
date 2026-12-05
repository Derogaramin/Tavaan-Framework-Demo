<?php

declare(strict_types=1);

namespace Tavaan\Engines\EventDispatcher;

/**
 * قرارداد گزینه‌های موتور Event Dispatcher (scaffolding فاز مهاجرت).
 */
interface EventDispatcherEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
