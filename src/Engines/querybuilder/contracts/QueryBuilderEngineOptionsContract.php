<?php

declare(strict_types=1);

namespace Tavaan\Engines\QueryBuilder;

/**
 * قرارداد گزینه‌های موتور Query Builder (scaffolding فاز مهاجرت).
 */
interface QueryBuilderEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
