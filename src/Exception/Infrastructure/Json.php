<?php

declare(strict_types=1);

namespace Tavaan\Exception\Infrastructure;

use Tavaan\Exception\InfrastructureException;

/**
 * برگهٔ نهایی درخت استثنا: خطای JSON — JSON error.
 *
 * کد یکتا: 2101 · شناسهٔ پیام: ERR_INFRA_JSON · والد: InfrastructureException
 * طبق قاعدهٔ تاکسونومی، استثناهای برگه final هستند.
 */
final class Json extends InfrastructureException
{
    protected const CODE = 2101;

    public const MESSAGE_ID = 'ERR_INFRA_JSON';

    protected const DEFAULT_MESSAGE = 'خطای کدگذاری/کدگشایی JSON — JSON encode/decode error';
}
