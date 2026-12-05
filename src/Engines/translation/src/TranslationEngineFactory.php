<?php

declare(strict_types=1);

namespace Tavaan\Engines\Translation;

final class TranslationEngineFactory
{
    public static function create(): TranslationEngine
    {
        return new TranslationEngine();
    }
}
