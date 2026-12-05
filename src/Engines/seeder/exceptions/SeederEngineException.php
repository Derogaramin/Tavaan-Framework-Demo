<?php

declare(strict_types=1);

namespace Tavaan\Engines\Seeder\Exceptions;

use Tavaan\Exception\TavaanException;

class SeederEngineException extends TavaanException
{
    protected const CODE = 9455;
    public const MESSAGE_ID = 'ERR_Seeder';
    protected const DEFAULT_MESSAGE = 'خطای موتور دادهٔ اولیه';
}
