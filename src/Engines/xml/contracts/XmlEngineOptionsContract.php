<?php

declare(strict_types=1);

namespace Tavaan\Engines\Xml;

/**
 * قرارداد گزینه‌های موتور XML (scaffolding فاز مهاجرت).
 */
interface XmlEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
