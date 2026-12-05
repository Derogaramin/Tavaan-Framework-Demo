<?php

declare(strict_types=1);

namespace Tavaan\Engines\Fixture\Exceptions;

use Tavaan\Exception\TavaanException;

class FixtureEngineException extends TavaanException
{
    protected const CODE = 9499;
    public const MESSAGE_ID = 'ERR_Fixture';
    protected const DEFAULT_MESSAGE = 'خطای موتور فیچر';
}
