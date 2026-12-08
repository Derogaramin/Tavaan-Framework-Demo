<?php

declare(strict_types=1);

namespace Tavaan\Engines\IntegrationWebhook;

/**
 * شیء مقدار نتیجهٔ ارسال وب‌هوک خروجی — تغییرناپذیر.
 *
 * نشانی، بدنه، وضعیت HTTP، پاسخ، و مهر زمان امضاشده را نگه می‌دارد. ارسال
 * همواره از طریق HttpTransport (NetworkGuard SSRF) انجام می‌شود — بدون curl/file_get_contents خام.
 */
final readonly class WebhookDelivery
{
    public function __construct(
        public string $url,
        public string $payload,
        public int $status,
        public string $response,
        public int $signedAt,
    ) {
    }

    public function isOk(): bool
    {
        return $this->status >= 200 && $this->status < 300;
    }
}
