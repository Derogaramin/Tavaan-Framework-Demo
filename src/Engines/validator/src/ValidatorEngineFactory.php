<?php

declare(strict_types=1);

namespace Tavaan\Engines\Validator;

final class ValidatorEngineFactory
{
    public static function create(): ValidatorEngine
    {
        return new ValidatorEngine();
    }
}
