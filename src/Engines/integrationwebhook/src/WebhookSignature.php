<?php

declare(strict_types=1);

namespace Tavaan\Engines\IntegrationWebhook;

/**
 * شیء مقدار امضای تجزیه‌شده از سرآیندهای ورودی — تغییرناپذیر.
 *
 * طرح، مقدار امضا (hex)، و مهر زمانی (اگر طرح زمان‌دار باشد) را نگه می‌دارد.
 * برای schemes زمان‌دار (Stripe/Slack) timestamp برای بررسی تلورانس استفاده می‌شود.
 */
final readonly class WebhookSignature
{
    public function __construct(
        public WebhookScheme $scheme,
        public string $value,
        public ?int $timestamp = null,
    ) {
    }
}
