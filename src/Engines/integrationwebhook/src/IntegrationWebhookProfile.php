<?php

declare(strict_types=1);

namespace Tavaan\Engines\IntegrationWebhook;

/**
 * نمایهٔ متادیتای موتور Integration & Webhook — تغییرناپذیر.
 */
final readonly class IntegrationWebhookProfile
{
    public function __construct(
        public string $id,
        public string $version,
        public string $group,
        public int $layer,
        public int $phase,
    ) {
    }

    public static function fromManifest(): self
    {
        return new self('engine.webhook', '0.1.0', 'integration', 2, 690);
    }
}
