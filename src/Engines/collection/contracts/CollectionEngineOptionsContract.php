<?php

declare(strict_types=1);

namespace Tavaan\Engines\Collection;

/**
 * قرارداد گزینه‌های موتور Collection (scaffolding فاز مهاجرت).
 */
interface CollectionEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
