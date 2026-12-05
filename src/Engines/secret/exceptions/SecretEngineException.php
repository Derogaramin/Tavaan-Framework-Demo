<?php

declare(strict_types=1);

namespace Tavaan\Engines\Secret\Exceptions;

use Tavaan\Exception\TavaanException;

class SecretEngineException extends TavaanException
{
    protected const CODE = 9492;
    public const MESSAGE_ID = 'ERR_Secret';
    protected const DEFAULT_MESSAGE = 'خطای موتور اسرار';
}
