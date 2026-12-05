<?php

declare(strict_types=1);

namespace Tavaan\Engines\OrmCore\Exceptions;

use Tavaan\Exception\TavaanException;

class OrmCoreEngineException extends TavaanException
{
    protected const CODE = 9435;
    public const MESSAGE_ID = 'ERR_OrmCore';
    protected const DEFAULT_MESSAGE = 'خطای موتور هستهٔ ORM';
}
