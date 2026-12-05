<?php

declare(strict_types=1);

namespace Tavaan\Exception\Manifest;

use Tavaan\Exception\ManifestException;

/**
 * برگهٔ نهایی درخت استثنا: نقض شمای مانیفست — Manifest schema violation.
 *
 * کد یکتا: 6103 · شناسهٔ پیام: ERR_MANIFEST_SCHEMA
 * طبق قاعدهٔ تاکسونومی، استثناهای برگه final هستند.
 */
final class Schema extends ManifestException
{
    protected const CODE = 6103;

    public const MESSAGE_ID = 'ERR_MANIFEST_SCHEMA';

    protected const DEFAULT_MESSAGE = 'نقض شمای مانیفست — Manifest schema violation';
}
