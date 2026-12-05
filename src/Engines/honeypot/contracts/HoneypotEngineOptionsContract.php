<?php

declare(strict_types=1);

namespace Tavaan\Engines\Honeypot;

/**
 * قرارداد گزینه‌های موتور Honeypot (scaffolding فاز مهاجرت).
 */
interface HoneypotEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
