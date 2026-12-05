<?php

declare(strict_types=1);

namespace Tavaan\Engines\Transaction\Exceptions;

use Tavaan\Exception\TavaanException;

class TransactionEngineException extends TavaanException
{
    protected const CODE = 9456;
    public const MESSAGE_ID = 'ERR_Transaction';
    protected const DEFAULT_MESSAGE = 'خطای موتور تراکنش';
}
