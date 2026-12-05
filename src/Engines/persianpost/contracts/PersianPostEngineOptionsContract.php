<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianPost;

/**
 * قرارداد گزینه‌های موتور Persian Post (scaffolding فاز مهاجرت).
 */
interface PersianPostEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
