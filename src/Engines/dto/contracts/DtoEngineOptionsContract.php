<?php

declare(strict_types=1);

namespace Tavaan\Engines\Dto;

/**
 * قرارداد گزینه‌های موتور DTO (scaffolding فاز مهاجرت).
 */
interface DtoEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
