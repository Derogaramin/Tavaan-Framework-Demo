<?php

declare(strict_types=1);

namespace Tavaan\Engines\StaticAnalyzer;

final class StaticAnalyzerEngineFactory
{
    public static function create(): StaticAnalyzerEngine
    {
        return new StaticAnalyzerEngine();
    }
}
