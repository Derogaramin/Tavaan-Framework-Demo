<?php

declare(strict_types=1);

namespace Tavaan\Engines\Audit;

final class AuditEngineFactory
{
    public static function create(): AuditEngine
    {
        return new AuditEngine();
    }
}
