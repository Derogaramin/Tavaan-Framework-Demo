<?php

declare(strict_types=1);

namespace Tavaan\Engines\Ulid\Exceptions;

use Tavaan\Exception\TavaanException;

class UlidEngineException extends TavaanException
{
    protected const CODE = 9422;
    public const MESSAGE_ID = 'ERR_Ulid';
    protected const DEFAULT_MESSAGE = 'خطای موتور ULID';
}
