<?php

declare(strict_types=1);

namespace Tavaan\Engines\ViewComposer;

/**
 * قرارداد گزینه‌های موتور View Composer (scaffolding فاز مهاجرت).
 */
interface ViewComposerEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
