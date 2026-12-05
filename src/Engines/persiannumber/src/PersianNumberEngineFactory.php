<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianNumber;

final class PersianNumberEngineFactory
{
    public static function create(): PersianNumberEngine
    {
        return new PersianNumberEngine();
    }
}
