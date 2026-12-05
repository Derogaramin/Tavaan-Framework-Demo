<?php

declare(strict_types=1);

namespace Tavaan\Exception\Engine;

use Tavaan\Exception\EngineException;

/**
 * برگهٔ نهایی درخت استثنا: شکست بوت موتور — Engine boot failure.
 *
 * کد یکتا: 10101 · شناسهٔ پیام: ERR_ENGINE_BOOT · والد: EngineException
 * طبق قاعدهٔ تاکسونومی، استثناهای برگه final هستند.
 */
final class Boot extends EngineException
{
    protected const CODE = 10101;

    public const MESSAGE_ID = 'ERR_ENGINE_BOOT';

    protected const DEFAULT_MESSAGE = 'شکست بوت موتور — Engine boot failure';
}
