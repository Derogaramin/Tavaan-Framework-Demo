<?php

declare(strict_types=1);

namespace Tavaan\Engines\Fixture;

/**
 * قرارداد گزینه‌های موتور Fixture (scaffolding فاز مهاجرت).
 */
interface FixtureEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
