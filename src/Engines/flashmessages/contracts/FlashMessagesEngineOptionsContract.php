<?php

declare(strict_types=1);

namespace Tavaan\Engines\FlashMessages;

/**
 * قرارداد گزینه‌های موتور Flash Messages (scaffolding فاز مهاجرت).
 */
interface FlashMessagesEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
