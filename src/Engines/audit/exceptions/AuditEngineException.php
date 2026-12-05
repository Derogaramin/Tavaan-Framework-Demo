<?php

declare(strict_types=1);

namespace Tavaan\Engines\Audit\Exceptions;

use Tavaan\Exception\TavaanException;

class AuditEngineException extends TavaanException
{
    protected const CODE = 9481;
    public const MESSAGE_ID = 'ERR_Audit';
    protected const DEFAULT_MESSAGE = 'خطای موتور ممیزی';
}
