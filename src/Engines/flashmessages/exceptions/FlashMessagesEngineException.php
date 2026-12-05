<?php

declare(strict_types=1);

namespace Tavaan\Engines\FlashMessages\Exceptions;

use Tavaan\Exception\TavaanException;

class FlashMessagesEngineException extends TavaanException
{
    protected const CODE = 9459;
    public const MESSAGE_ID = 'ERR_FlashMessages';
    protected const DEFAULT_MESSAGE = 'خطای موتور پیام‌های یک‌بارمصرف';
}
