<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianAddress\Exceptions;

use Tavaan\Exception\TavaanException;

class PersianAddressEngineException extends TavaanException
{
    protected const CODE = 9441;
    public const MESSAGE_ID = 'ERR_PersianAddress';
    protected const DEFAULT_MESSAGE = 'خطای موتور آدرس فارسی';
}
