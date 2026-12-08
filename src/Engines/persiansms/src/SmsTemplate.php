<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianSms;

/**
 * قالب پیامک OTP — name + params (برای verifyCode/lookup).
 */
final readonly class SmsTemplate
{
    public function __construct(
        public string $name,
        /** @var array<string, string> */
        public array $params,
    ) {
    }
}
