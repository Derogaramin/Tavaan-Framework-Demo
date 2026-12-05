<?php

declare(strict_types=1);

namespace Tavaan\Services\PaymentGateway\Exceptions;

use Tavaan\Exception\TavaanException;

class PaymentGatewayException extends TavaanException
{
    protected const CODE = 9001;
    public const MESSAGE_ID = 'ERR_PaymentGateway';
    protected const DEFAULT_MESSAGE = 'خطای واحد PaymentGateway';
}
