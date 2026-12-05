<?php

declare(strict_types=1);

namespace Tavaan\Engines\Archive\Exceptions;

use Tavaan\Exception\TavaanException;

class ArchiveEngineException extends TavaanException
{
    protected const CODE = 9414;
    public const MESSAGE_ID = 'ERR_Archive';
    protected const DEFAULT_MESSAGE = 'خطای موتور آرشیو';
}
