<?php

declare(strict_types=1);

namespace Tavaan\Engines\EntityFactory\Exceptions;

use Tavaan\Exception\TavaanException;

class EntityFactoryEngineException extends TavaanException
{
    protected const CODE = 9431;
    public const MESSAGE_ID = 'ERR_EntityFactory';
    protected const DEFAULT_MESSAGE = 'خطای موتور کارخانهٔ Entity';
}
