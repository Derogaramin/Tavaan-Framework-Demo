<?php

declare(strict_types=1);

namespace Tavaan\Engines\AuditTrail\Exceptions;

use Tavaan\Exception\TavaanException;

class AuditTrailEngineException extends TavaanException
{
    protected const CODE = 9425;
    public const MESSAGE_ID = 'ERR_AuditTrail';
    protected const DEFAULT_MESSAGE = 'خطای موتور رد ممیزی';
}
