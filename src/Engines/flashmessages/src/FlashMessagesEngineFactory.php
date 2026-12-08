<?php

declare(strict_types=1);

namespace Tavaan\Engines\FlashMessages;

use Tavaan\Engines\Session\SessionEngine;

/**
 * کارخانهٔ موتور پیام‌های گذرا.
 *
 * وابستگی واقعی تزریق می‌شود: SessionEngine (backend بار پیام‌ها).
 * هیچ‌سازی بدون آرگومان مجاز نیست (session-backed بودن الزامی است).
 */
final class FlashMessagesEngineFactory
{
    public static function create(SessionEngine $session): FlashMessagesEngine
    {
        return new FlashMessagesEngine($session);
    }
}
