<?php

declare(strict_types=1);

namespace Tavaan\Engines\SchemaBuilder;

/**
 * قرارداد گزینه‌های موتور Schema Builder (scaffolding فاز مهاجرت).
 */
interface SchemaBuilderEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
