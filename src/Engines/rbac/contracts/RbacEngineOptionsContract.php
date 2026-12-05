<?php

declare(strict_types=1);

namespace Tavaan\Engines\Rbac;

/**
 * قرارداد گزینه‌های موتور RBAC (scaffolding فاز مهاجرت).
 */
interface RbacEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
