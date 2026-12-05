<?php

declare(strict_types=1);

namespace Tavaan\Engines\TemplateCompiler;

final class TemplateCompilerEngineFactory
{
    public static function create(): TemplateCompilerEngine
    {
        return new TemplateCompilerEngine();
    }
}
