<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianSms;

/**
 * پیکربندی یک ارائه‌دهندهٔ پیامک — apiKey/lineNumber/sender همگی از SecretEngine.
 */
final readonly class ProviderConfig
{
    public function __construct(
        public string $name,
        public string $apiKey,
        public string $lineNumber,
        public string $sender,
        public string $baseUrl = 'https://api.kavenegar.com/v1',
    ) {
    }
}
