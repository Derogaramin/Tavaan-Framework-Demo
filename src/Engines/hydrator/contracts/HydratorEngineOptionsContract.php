<?php

declare(strict_types=1);

namespace Tavaan\Engines\Hydrator;

/**
 * قرارداد گزینه‌های موتور Hydrator (scaffolding فاز مهاجرت).
 */
interface HydratorEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
