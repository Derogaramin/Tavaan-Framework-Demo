<?php

declare(strict_types=1);

namespace Tavaan\Engines\IdentityMap\Exceptions;

use Tavaan\Exception\TavaanException;

class IdentityMapEngineException extends TavaanException
{
    protected const CODE = 9433;
    public const MESSAGE_ID = 'ERR_IdentityMap';
    protected const DEFAULT_MESSAGE = 'خطای موتور نگاشت هویت';
}
