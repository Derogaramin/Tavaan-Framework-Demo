<?php

declare(strict_types=1);

namespace Tavaan\Engines\Request;

/**
 * ورودی خام درخواست — شیء مقدار تغییرناپذیر (موتور ۳۸).
 *
 * بسته‌بندی هدرها/کوکی‌ها/فایل‌ها/بدنه/سرور/پیکربندی برای سازندهٔ RequestEngine
 * (نگه‌داری تعداد پارامتر سازنده ≤۵). هدرها با کلید کوچک نگه‌داری می‌شوند.
 *
 * @param array<string, string> $headers
 * @param array<string, string> $cookies
 * @param array<string, mixed>  $files
 * @param array<string, mixed>  $server
 */
final readonly class RequestInput
{
    public function __construct(
        public array $headers = [],
        public array $cookies = [],
        public array $files = [],
        public string $body = '',
        public array $server = [],
        public RequestConfig $config = new RequestConfig(),
    ) {
    }
}
