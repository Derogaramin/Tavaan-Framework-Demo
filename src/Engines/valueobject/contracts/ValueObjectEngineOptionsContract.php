<?php

declare(strict_types=1);

namespace Tavaan\Engines\ValueObject;

/**
 * قرارداد گزینه‌های موتور Value Object (scaffolding فاز مهاجرت).
 */
interface ValueObjectEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
