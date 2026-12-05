<?php

declare(strict_types=1);

namespace Tavaan\Engines\Encryption\Exceptions;

use Tavaan\Exception\TavaanException;

class EncryptionEngineException extends TavaanException
{
    protected const CODE = 9485;
    public const MESSAGE_ID = 'ERR_Encryption';
    protected const DEFAULT_MESSAGE = 'خطای موتور رمزنگاری';
}
