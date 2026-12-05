<?php

declare(strict_types=1);

namespace Tavaan\Engines\Seeder;

/**
 * قرارداد گزینه‌های موتور Seeder (scaffolding فاز مهاجرت).
 */
interface SeederEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
