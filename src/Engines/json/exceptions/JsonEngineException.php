<?php

declare(strict_types=1);

namespace Tavaan\Engines\Json\Exceptions;

use Tavaan\Exception\TavaanException;

class JsonEngineException extends TavaanException
{
    protected const CODE = 9360;
    public const MESSAGE_ID = 'ERR_Json';
    protected const DEFAULT_MESSAGE = 'خطای موتور جیسون';
}
