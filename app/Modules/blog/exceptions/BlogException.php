<?php

declare(strict_types=1);

namespace Tavaan\Modules\Blog\Exceptions;

use Tavaan\Exception\TavaanException;

class BlogException extends TavaanException
{
    protected const CODE = 9001;
    public const MESSAGE_ID = 'ERR_Blog';
    protected const DEFAULT_MESSAGE = 'خطای واحد Blog';
}
