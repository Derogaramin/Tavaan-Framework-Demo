<?php

declare(strict_types=1);

namespace Tavaan\Engines\Repository;

/**
 * قرارداد گزینه‌های موتور Repository (scaffolding فاز مهاجرت).
 */
interface RepositoryEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
