<?php

declare(strict_types=1);

namespace Tavaan\Engines\Upload;

/**
 * قرارداد گزینه‌های موتور Upload (scaffolding فاز مهاجرت).
 */
interface UploadEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
