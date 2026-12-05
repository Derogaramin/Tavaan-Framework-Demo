<?php

declare(strict_types=1);

namespace Tavaan\Engines\FlashMessages;

final class FlashMessagesEngineFactory
{
    public static function create(): FlashMessagesEngine
    {
        return new FlashMessagesEngine();
    }
}
