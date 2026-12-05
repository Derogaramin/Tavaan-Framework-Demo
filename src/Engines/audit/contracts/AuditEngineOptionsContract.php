<?php

declare(strict_types=1);

namespace Tavaan\Engines\Audit;

/**
 * قرارداد گزینه‌های موتور Audit (scaffolding فاز مهاجرت).
 */
interface AuditEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
