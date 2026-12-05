<?php

declare(strict_types=1);

namespace Tavaan\Engines\SoftDelete\Exceptions;

use Tavaan\Exception\TavaanException;

class SoftDeleteEngineException extends TavaanException
{
    protected const CODE = 9438;
    public const MESSAGE_ID = 'ERR_SoftDelete';
    protected const DEFAULT_MESSAGE = 'خطای موتور حذف نرم';
}
