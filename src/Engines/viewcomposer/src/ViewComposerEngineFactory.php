<?php

declare(strict_types=1);

namespace Tavaan\Engines\ViewComposer;

final class ViewComposerEngineFactory
{
    public static function create(): ViewComposerEngine
    {
        return new ViewComposerEngine();
    }
}
