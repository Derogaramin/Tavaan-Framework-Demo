<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianPayment\Exceptions;

use Tavaan\Exception\TavaanException;

class PersianPaymentEngineException extends TavaanException
{
    protected const CODE = 9444;
    public const MESSAGE_ID = 'ERR_PersianPayment';
    protected const DEFAULT_MESSAGE = 'خطای موتور پرداخت فارسی';
}
