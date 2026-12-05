<?php

declare(strict_types=1);

namespace Tavaan\Engines\Slug;

final class SlugEngineFactory
{
    public static function create(): SlugEngine
    {
        return new SlugEngine();
    }
}
