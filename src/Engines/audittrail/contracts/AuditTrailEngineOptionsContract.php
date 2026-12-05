<?php

declare(strict_types=1);

namespace Tavaan\Engines\AuditTrail;

/**
 * قرارداد گزینه‌های موتور Audit Trail (scaffolding فاز مهاجرت).
 */
interface AuditTrailEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
