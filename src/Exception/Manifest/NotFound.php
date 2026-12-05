<?php

declare(strict_types=1);

namespace Tavaan\Exception\Manifest;

use Tavaan\Exception\ManifestException;

/**
 * برگهٔ نهایی درخت استثنا: مانیفست یافت نشد — Manifest not found.
 *
 * کد یکتا: 6101 · شناسهٔ پیام: ERR_MANIFEST_NOT_FOUND
 * طبق قاعدهٔ تاکسونومی، استثناهای برگه final هستند.
 */
final class NotFound extends ManifestException
{
    protected const CODE = 6101;

    public const MESSAGE_ID = 'ERR_MANIFEST_NOT_FOUND';

    protected const DEFAULT_MESSAGE = 'مانیفست یافت نشد — Manifest not found';
}
