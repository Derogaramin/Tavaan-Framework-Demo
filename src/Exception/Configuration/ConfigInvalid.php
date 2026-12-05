<?php

declare(strict_types=1);

namespace Tavaan\Exception\Configuration;

use Tavaan\Exception\ConfigurationException;

/**
 * برگهٔ نهایی درخت استثنا: پیکربندی نامعتبر — Invalid config.
 *
 * کد یکتا: 5102 · شناسهٔ پیام: ERR_CONFIG_INVALID · والد: ConfigurationException
 * طبق قاعدهٔ تاکسونومی، استثناهای برگه final هستند.
 */
final class ConfigInvalid extends ConfigurationException
{
    protected const CODE = 5102;

    public const MESSAGE_ID = 'ERR_CONFIG_INVALID';

    protected const DEFAULT_MESSAGE = 'پیکربندی نامعتبر — Invalid config';
}
