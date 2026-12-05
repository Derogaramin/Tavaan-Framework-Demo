<?php

declare(strict_types=1);

namespace Tavaan\Engines\Pagination;

/**
 * قرارداد گزینه‌های موتور Pagination (scaffolding فاز مهاجرت).
 */
interface PaginationEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
