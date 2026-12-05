<?php

declare(strict_types=1);

namespace Tavaan\Engines\Captcha\Exceptions;

use Tavaan\Exception\TavaanException;

class CaptchaEngineException extends TavaanException
{
    protected const CODE = 9483;
    public const MESSAGE_ID = 'ERR_Captcha';
    protected const DEFAULT_MESSAGE = 'خطای موتور کپچا';
}
