<?php

declare(strict_types=1);

namespace Tavaan\Engines\RelationshipManager\Exceptions;

use Tavaan\Exception\TavaanException;

class RelationshipManagerEngineException extends TavaanException
{
    protected const CODE = 9437;
    public const MESSAGE_ID = 'ERR_RelationshipManager';
    protected const DEFAULT_MESSAGE = 'خطای موتور مدیر رابطه';
}
