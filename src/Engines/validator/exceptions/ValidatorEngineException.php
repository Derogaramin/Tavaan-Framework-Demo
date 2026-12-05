<?php

declare(strict_types=1);

namespace Tavaan\Engines\Validator\Exceptions;

use Tavaan\Exception\TavaanException;

class ValidatorEngineException extends TavaanException
{
    protected const CODE = 9471;
    public const MESSAGE_ID = 'ERR_Validator';
    protected const DEFAULT_MESSAGE = 'خطای موتور اعتبارسنج';
}
