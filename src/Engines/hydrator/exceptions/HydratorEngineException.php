<?php

declare(strict_types=1);

namespace Tavaan\Engines\Hydrator\Exceptions;

use Tavaan\Exception\TavaanException;

class HydratorEngineException extends TavaanException
{
    protected const CODE = 9432;
    public const MESSAGE_ID = 'ERR_Hydrator';
    protected const DEFAULT_MESSAGE = 'خطای موتور هیدراتور';
}
