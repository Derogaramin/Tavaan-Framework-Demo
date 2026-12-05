<?php

declare(strict_types=1);

namespace Tavaan\Engines\Encryption;

final class EncryptionEngineFactory
{
    public static function create(): EncryptionEngine
    {
        return new EncryptionEngine();
    }
}
