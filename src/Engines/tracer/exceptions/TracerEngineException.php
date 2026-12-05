<?php

declare(strict_types=1);

namespace Tavaan\Engines\Tracer\Exceptions;

use Tavaan\Exception\TavaanException;

class TracerEngineException extends TavaanException
{
    protected const CODE = 9428;
    public const MESSAGE_ID = 'ERR_Tracer';
    protected const DEFAULT_MESSAGE = 'خطای موتور ردیاب';
}
