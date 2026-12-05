<?php

declare(strict_types=1);

namespace Tavaan\Engines\IntegrationWebhook;

/**
 * قرارداد گزینه‌های موتور Integration & Webhook (scaffolding فاز مهاجرت).
 */
interface IntegrationWebhookEngineOptionsContract
{
    public function manifest(): \Tavaan\Contracts\Manifest;
}
