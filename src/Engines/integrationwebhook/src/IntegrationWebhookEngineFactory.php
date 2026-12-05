<?php

declare(strict_types=1);

namespace Tavaan\Engines\IntegrationWebhook;

final class IntegrationWebhookEngineFactory
{
    public static function create(): IntegrationWebhookEngine
    {
        return new IntegrationWebhookEngine();
    }
}
