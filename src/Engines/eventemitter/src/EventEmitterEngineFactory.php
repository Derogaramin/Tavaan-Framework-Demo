<?php

declare(strict_types=1);

namespace Tavaan\Engines\EventEmitter;

use Tavaan\Engines\EventBus\EventBusEngine;

/**
 * کارخانهٔ موتور صدورکنندهٔ رویداد (موتور ۹۴).
 *
 * EventBusEngine اختیاری است: بدون آن، ضبط‌کنندهٔ مستقل (works standalone)؛
 * با آن، on()/off()/emit() به bus واگذار می‌کنند.
 */
final class EventEmitterEngineFactory
{
    public static function create(?EventBusEngine $bus = null): EventEmitterEngine
    {
        return new EventEmitterEngine($bus);
    }
}
