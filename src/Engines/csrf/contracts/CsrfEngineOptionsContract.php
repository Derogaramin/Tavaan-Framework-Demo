<?php

declare(strict_types=1);

namespace Tavaan\Engines\Csrf;

/**
 * قرارداد گزینه‌های موتور CSRF (scaffolding فاز مهاجرت).
 */
interface CsrfEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
