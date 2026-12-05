<?php

declare(strict_types=1);

namespace Tavaan\Engines\UnitOfWork\Exceptions;

use Tavaan\Exception\TavaanException;

class UnitOfWorkEngineException extends TavaanException
{
    protected const CODE = 9440;
    public const MESSAGE_ID = 'ERR_UnitOfWork';
    protected const DEFAULT_MESSAGE = 'خطای موتور واحد کار';
}
