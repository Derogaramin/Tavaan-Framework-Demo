<?php

declare(strict_types=1);

namespace Tavaan\Engines\EventEmitter;

/**
 * قرارداد گزینه‌های موتور Event Emitter (scaffolding فاز مهاجرت).
 */
interface EventEmitterEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
