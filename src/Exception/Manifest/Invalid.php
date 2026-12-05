<?php

declare(strict_types=1);

namespace Tavaan\Exception\Manifest;

use Tavaan\Exception\ManifestException;

/**
 * برگهٔ نهایی درخت استثنا: مانیفست نامعتبر — Invalid manifest.
 *
 * کد یکتا: 6102 · شناسهٔ پیام: ERR_MANIFEST_INVALID
 * طبق قاعدهٔ تاکسونومی، استثناهای برگه final هستند.
 */
final class Invalid extends ManifestException
{
    protected const CODE = 6102;

    public const MESSAGE_ID = 'ERR_MANIFEST_INVALID';

    protected const DEFAULT_MESSAGE = 'مانیفست نامعتبر — Invalid manifest';
}
