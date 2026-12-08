<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianSms;

/**
 * پیکربندی یک ارائه‌دهندهٔ پیامک — apiKey/lineNumber/sender همگی از SecretEngine.
 *
 * M-Farapayamak-field (دور ۲): فیلد اختصاصی `password` (اختیاری) برای فراپیامک
 * افزود شد — پیش از این `sender` به‌اشتباه به‌عنوان password فراپیامک به‌کار
 * می‌رفت. `password` برای کاوه‌نگار null است ( backward compat)؛ فراپیامک در
 * نبود `password` به `sender` بازمی‌گردد (legacy configs).
 */
final readonly class ProviderConfig
{
    public function __construct(
        public string $name,
        public string $apiKey,
        public string $lineNumber,
        public string $sender,
        public string $baseUrl = 'https://api.kavenegar.com/v1',
        public ?string $password = null,
    ) {
    }
}
