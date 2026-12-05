<?php

declare(strict_types=1);

namespace Tavaan\Engines\Auth;

/**
 * قرارداد گزینه‌های موتور Auth (scaffolding فاز مهاجرت).
 */
interface AuthEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
