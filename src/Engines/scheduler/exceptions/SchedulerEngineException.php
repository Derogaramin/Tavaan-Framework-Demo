<?php

declare(strict_types=1);

namespace Tavaan\Engines\Scheduler\Exceptions;

use Tavaan\Exception\TavaanException;

class SchedulerEngineException extends TavaanException
{
    protected const CODE = 9479;
    public const MESSAGE_ID = 'ERR_Scheduler';
    protected const DEFAULT_MESSAGE = 'خطای موتور زمان‌بند';
}
