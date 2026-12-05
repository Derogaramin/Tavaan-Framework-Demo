<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianPost;

final class PersianPostEngineFactory
{
    public static function create(): PersianPostEngine
    {
        return new PersianPostEngine();
    }
}
