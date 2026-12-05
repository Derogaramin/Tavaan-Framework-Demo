<?php

declare(strict_types=1);

namespace Tavaan\Engines\Image\Exceptions;

use Tavaan\Exception\TavaanException;

class ImageEngineException extends TavaanException
{
    protected const CODE = 9418;
    public const MESSAGE_ID = 'ERR_Image';
    protected const DEFAULT_MESSAGE = 'خطای موتور تصویر';
}
