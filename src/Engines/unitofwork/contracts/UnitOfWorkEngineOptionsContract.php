<?php

declare(strict_types=1);

namespace Tavaan\Engines\UnitOfWork;

/**
 * قرارداد گزینه‌های موتور Unit of Work (scaffolding فاز مهاجرت).
 */
interface UnitOfWorkEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
