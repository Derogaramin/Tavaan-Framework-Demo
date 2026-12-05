<?php

declare(strict_types=1);

namespace Tavaan\Engines\Hashing;

/**
 * قرارداد گزینه‌های موتور Hashing (scaffolding فاز مهاجرت).
 */
interface HashingEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
