<?php

declare(strict_types=1);

namespace Tavaan\Engines\Mock\Exceptions;

use Tavaan\Exception\TavaanException;

class MockEngineException extends TavaanException
{
    protected const CODE = 9500;
    public const MESSAGE_ID = 'ERR_Mock';
    protected const DEFAULT_MESSAGE = 'خطای موتور ماک';
}
