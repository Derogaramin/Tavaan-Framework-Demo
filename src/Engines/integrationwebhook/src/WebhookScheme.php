<?php

declare(strict_types=1);

namespace Tavaan\Engines\IntegrationWebhook;

/**
 * شمای امضای وب‌هوک — طرح‌های رایج ورودی.
 *
 * هر طرح سرآیند/قالب امضای مخصوص خود را دارد (GitHub X-Hub-Signature-256،
 * Stripe-Signature با timestamp، Slack X-Slack-Signature+Timestamp، Generic).
 */
enum WebhookScheme: string
{
    case Github = 'github';
    case Stripe = 'stripe';
    case Slack = 'slack';
    case Generic = 'generic';

    public function label(): string
    {
        return $this->value;
    }
}
