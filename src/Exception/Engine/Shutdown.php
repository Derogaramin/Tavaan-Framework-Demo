<?php

declare(strict_types=1);

namespace Tavaan\Exception\Engine;

use Tavaan\Exception\EngineException;

/**
 * برگهٔ نهایی درخت استثنا: شکست خاموشی موتور — Engine shutdown failure.
 *
 * کد یکتا: 10102 · شناسهٔ پیام: ERR_ENGINE_SHUTDOWN · والد: EngineException
 * طبق قاعدهٔ تاکسونومی، استثناهای برگه final هستند.
 */
final class Shutdown extends EngineException
{
    protected const CODE = 10102;

    public const MESSAGE_ID = 'ERR_ENGINE_SHUTDOWN';

    protected const DEFAULT_MESSAGE = 'شکست خاموشی موتور — Engine shutdown failure';
}
