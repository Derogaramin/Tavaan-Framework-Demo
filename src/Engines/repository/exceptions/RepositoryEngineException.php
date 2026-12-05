<?php

declare(strict_types=1);

namespace Tavaan\Engines\Repository\Exceptions;

use Tavaan\Exception\TavaanException;

class RepositoryEngineException extends TavaanException
{
    protected const CODE = 9453;
    public const MESSAGE_ID = 'ERR_Repository';
    protected const DEFAULT_MESSAGE = 'خطای موتور مخزن';
}
