<?php

declare(strict_types=1);

namespace Tavaan\Engines\Secret;

final class SecretEngineFactory
{
    public static function create(): SecretEngine
    {
        return new SecretEngine();
    }
}
