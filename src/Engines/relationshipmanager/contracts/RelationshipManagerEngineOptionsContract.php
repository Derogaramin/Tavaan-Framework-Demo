<?php

declare(strict_types=1);

namespace Tavaan\Engines\RelationshipManager;

/**
 * قرارداد گزینه‌های موتور Relationship Manager (scaffolding فاز مهاجرت).
 */
interface RelationshipManagerEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
