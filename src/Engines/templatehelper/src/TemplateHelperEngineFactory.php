<?php

declare(strict_types=1);

namespace Tavaan\Engines\TemplateHelper;

final class TemplateHelperEngineFactory
{
    public static function create(): TemplateHelperEngine
    {
        return new TemplateHelperEngine();
    }
}
