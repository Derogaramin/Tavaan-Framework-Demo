<?php

declare(strict_types=1);

namespace Tavaan\Engines\TestRunner\Exceptions;

use Tavaan\Exception\TavaanException;

class TestRunnerEngineException extends TavaanException
{
    protected const CODE = 9501;
    public const MESSAGE_ID = 'ERR_TestRunner';
    protected const DEFAULT_MESSAGE = 'خطای موتور اجراکنندهٔ تست';
}
