<?php

declare(strict_types=1);

namespace Tavaan\Engines\SecurityMonitor\Exceptions;

use Tavaan\Exception\TavaanException;

class SecurityMonitorEngineException extends TavaanException
{
    protected const CODE = 9493;
    public const MESSAGE_ID = 'ERR_SecurityMonitor';
    protected const DEFAULT_MESSAGE = 'خطای موتور پایش امنیت';
}
