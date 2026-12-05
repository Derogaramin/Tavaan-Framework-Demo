<?php

declare(strict_types=1);

namespace Tavaan\Engines\Outbox;

/**
 * قرارداد گزینه‌های موتور Outbox (scaffolding فاز مهاجرت).
 */
interface OutboxEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
