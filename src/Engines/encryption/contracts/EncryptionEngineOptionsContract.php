<?php

declare(strict_types=1);

namespace Tavaan\Engines\Encryption;

/**
 * قرارداد گزینه‌های موتور Encryption (scaffolding فاز مهاجرت).
 */
interface EncryptionEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
