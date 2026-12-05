<?php

declare(strict_types=1);

namespace Tavaan\Exception\Manifest;

use Tavaan\Exception\ManifestException;

/**
 * برگهٔ نهایی درخت استثنا: ناسازگاری نسخهٔ مانیفست — Manifest version mismatch.
 *
 * کد یکتا: 6105 · شناسهٔ پیام: ERR_MANIFEST_VERSION
 * طبق قاعدهٔ تاکسونومی، استثناهای برگه final هستند.
 */
final class Version extends ManifestException
{
    protected const CODE = 6105;

    public const MESSAGE_ID = 'ERR_MANIFEST_VERSION';

    protected const DEFAULT_MESSAGE = 'ناسازگاری نسخهٔ مانیفست — Manifest version mismatch';
}
