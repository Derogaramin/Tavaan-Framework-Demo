<?php

declare(strict_types=1);

namespace Tavaan\Exception\Container;

use Tavaan\Exception\ContainerException;

/**
 * برگهٔ نهایی درخت استثنا: چرخهٔ اتصال — Binding cycle.
 *
 * کد یکتا: 17102 · شناسهٔ پیام: ERR_BINDING_CYCLE · والد: ContainerException
 * طبق قاعدهٔ تاکسونومی، استثناهای برگه final هستند.
 */
final class BindingCycle extends ContainerException
{
    protected const CODE = 17102;

    public const MESSAGE_ID = 'ERR_BINDING_CYCLE';

    protected const DEFAULT_MESSAGE = 'چرخهٔ اتصال — Binding cycle';
}
