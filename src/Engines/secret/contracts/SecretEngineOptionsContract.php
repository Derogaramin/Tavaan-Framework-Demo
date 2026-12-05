<?php

declare(strict_types=1);

namespace Tavaan\Engines\Secret;

/**
 * قرارداد گزینه‌های موتور Secret (scaffolding فاز مهاجرت).
 */
interface SecretEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
