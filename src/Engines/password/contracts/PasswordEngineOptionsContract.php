<?php

declare(strict_types=1);

namespace Tavaan\Engines\Password;

/**
 * قرارداد گزینه‌های موتور Password (scaffolding فاز مهاجرت).
 */
interface PasswordEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
