<?php

declare(strict_types=1);

namespace Tavaan\Exception\Container;

use Tavaan\Exception\ContainerException;

/**
 * برگهٔ نهایی درخت استثنا: شکست در حل اتصال — Binding resolution failure.
 *
 * کد یکتا: 17103 · شناسهٔ پیام: ERR_BINDING_RESOLUTION · والد: ContainerException
 * طبق قاعدهٔ تاکسونومی، استثناهای برگه final هستند.
 */
final class BindingResolution extends ContainerException
{
    protected const CODE = 17103;

    public const MESSAGE_ID = 'ERR_BINDING_RESOLUTION';

    protected const DEFAULT_MESSAGE = 'شکست در حل اتصال — Binding resolution failure';
}
