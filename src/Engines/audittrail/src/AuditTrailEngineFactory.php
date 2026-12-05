<?php

declare(strict_types=1);

namespace Tavaan\Engines\AuditTrail;

final class AuditTrailEngineFactory
{
    public static function create(): AuditTrailEngine
    {
        return new AuditTrailEngine();
    }
}
