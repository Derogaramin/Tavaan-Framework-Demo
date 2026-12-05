<?php

declare(strict_types=1);

namespace Tavaan\Engines\Rbac\Exceptions;

use Tavaan\Exception\TavaanException;

class RbacEngineException extends TavaanException
{
    protected const CODE = 9491;
    public const MESSAGE_ID = 'ERR_Rbac';
    protected const DEFAULT_MESSAGE = 'خطای موتور کنترل دسترسی مبتنی بر نقش';
}
