<?php

declare(strict_types=1);

namespace Tavaan\Engines\Slug;

/**
 * قرارداد گزینه‌های موتور Slug (scaffolding فاز مهاجرت).
 */
interface SlugEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
