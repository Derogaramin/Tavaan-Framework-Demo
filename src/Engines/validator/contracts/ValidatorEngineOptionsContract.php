<?php

declare(strict_types=1);

namespace Tavaan\Engines\Validator;

/**
 * قرارداد گزینه‌های موتور Validator (scaffolding فاز مهاجرت).
 */
interface ValidatorEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
