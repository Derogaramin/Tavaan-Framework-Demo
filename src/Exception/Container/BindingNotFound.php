<?php

declare(strict_types=1);

namespace Tavaan\Exception\Container;

use Tavaan\Exception\ContainerException;

/**
 * برگهٔ نهایی درخت استثنا: اتصال یافت نشد — Binding not found.
 *
 * کد یکتا: 17101 · شناسهٔ پیام: ERR_BINDING_NOT_FOUND · والد: ContainerException
 * طبق قاعدهٔ تاکسونومی، استثناهای برگه final هستند.
 */
final class BindingNotFound extends ContainerException
{
    protected const CODE = 17101;

    public const MESSAGE_ID = 'ERR_BINDING_NOT_FOUND';

    protected const DEFAULT_MESSAGE = 'اتصال یافت نشد — Binding not found';
}
