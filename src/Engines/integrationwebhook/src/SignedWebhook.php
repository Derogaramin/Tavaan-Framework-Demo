<?php

declare(strict_types=1);

namespace Tavaan\Engines\IntegrationWebhook;

/**
 * شیء مقدار یک وب‌هوک ورودی تأییدشده — تغییرناپذیر.
 *
 * بدنه، امضای تجزیه‌شده، مهر زمانی، nonce (برای ضد-replay)، و پرچم تأیید را
 * نگه می‌دارد. تأیید همواره با safeCompare زمان-ثابت و تلورانس ±۳۰۰s انجام می‌شود.
 */
final readonly class SignedWebhook
{
    public function __construct(
        public string $body,
        public ?WebhookSignature $signature,
        public ?int $timestamp,
        public ?string $nonce,
        public bool $verified,
    ) {
    }
}
