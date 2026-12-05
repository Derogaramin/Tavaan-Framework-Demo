<?php

declare(strict_types=1);

namespace Tavaan\Engines\EntityFactory;

/**
 * قرارداد گزینه‌های موتور Entity Factory (scaffolding فاز مهاجرت).
 */
interface EntityFactoryEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
