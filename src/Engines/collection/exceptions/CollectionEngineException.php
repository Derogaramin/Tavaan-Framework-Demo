<?php

declare(strict_types=1);

namespace Tavaan\Engines\Collection\Exceptions;

use Tavaan\Exception\TavaanException;

class CollectionEngineException extends TavaanException
{
    protected const CODE = 9429;
    public const MESSAGE_ID = 'ERR_Collection';
    protected const DEFAULT_MESSAGE = 'خطای موتور مجموعه';
}
