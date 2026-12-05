<?php

declare(strict_types=1);

namespace Tavaan\Engines\Hashing\Exceptions;

use Tavaan\Exception\TavaanException;

class HashingEngineException extends TavaanException
{
    protected const CODE = 9487;
    public const MESSAGE_ID = 'ERR_Hashing';
    protected const DEFAULT_MESSAGE = 'خطای موتور هش';
}
