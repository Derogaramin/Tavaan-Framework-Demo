<?php

declare(strict_types=1);

namespace Tavaan\Engines\Math;

/**
 * کارخانهٔ موتور ریاضیات.
 */
final class MathEngineFactory
{
    public static function create(): MathEngine
    {
        return new MathEngine();
    }
}
