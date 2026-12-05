<?php

declare(strict_types=1);

namespace Tavaan\Engines\Uuid\Exceptions;

use Tavaan\Exception\TavaanException;

class UuidException extends TavaanException
{
    protected const CODE = 1056;

    public const MESSAGE_ID = 'ERR_UUID';

    protected const DEFAULT_MESSAGE = 'خطای موتور UUID — uuid engine error';
}
