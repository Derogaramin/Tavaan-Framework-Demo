<?php

declare(strict_types=1);

namespace Tavaan\Exception\Manifest;

use Tavaan\Exception\ManifestException;

/**
 * برگهٔ نهایی درخت استثنا: تضاد مانیفست — Manifest conflict.
 *
 * کد یکتا: 6104 · شناسهٔ پیام: ERR_MANIFEST_CONFLICT
 * طبق قاعدهٔ تاکسونومی، استثناهای برگه final هستند.
 */
final class Conflict extends ManifestException
{
    protected const CODE = 6104;

    public const MESSAGE_ID = 'ERR_MANIFEST_CONFLICT';

    protected const DEFAULT_MESSAGE = 'تضاد مانیفست — Manifest conflict';
}
