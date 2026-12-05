<?php

declare(strict_types=1);

namespace Tavaan\Engines\IntegrationWebhook\Exceptions;

use Tavaan\Exception\TavaanException;

class IntegrationWebhookEngineException extends TavaanException
{
    protected const CODE = 9413;
    public const MESSAGE_ID = 'ERR_IntegrationWebhook';
    protected const DEFAULT_MESSAGE = 'خطای موتور یکپارچه‌سازی و وب‌هوک';
}
