<?php

declare(strict_types=1);

namespace Tavaan\Exception\Configuration;

use Tavaan\Exception\ConfigurationException;

/**
 * برگهٔ نهایی درخت استثنا: پیکربندی یافت نشد — Config not found.
 *
 * کد یکتا: 5101 · شناسهٔ پیام: ERR_CONFIG_NOT_FOUND · والد: ConfigurationException
 * طبق قاعدهٔ تاکسونومی، استثناهای برگه final هستند.
 */
final class ConfigNotFound extends ConfigurationException
{
    protected const CODE = 5101;

    public const MESSAGE_ID = 'ERR_CONFIG_NOT_FOUND';

    protected const DEFAULT_MESSAGE = 'پیکربندی یافت نشد — Config not found';
}
