<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianSms;

/**
 * مقدار-شیء پیامک — گیرنده + متن + رمزنگاری (GSM-7/UCS-2) + تعداد بخش.
 *
 * پیامک فارسی UCS-2 است (۷۰ نویسه/بخش در حالت تک‌بخشی، ۶۷ در چندبخشی)؛
 * متن GSM-7 (لاتین) ۱۶۰ نویسه/بخش (۱۵۳ چندبخشی) است. `segments` تعداد بخش‌های
 * لازم را برمی‌گرداند — `SmsMessage(…, 75-char Persian)` → segments===2.
 */
final readonly class SmsMessage
{
    public const string ENCODING_GSM7 = 'gsm-7';
    public const string ENCODING_UCS2 = 'ucs-2';

    public string $encoding;

    public int $segments;

    public function __construct(
        public string $to,
        public string $body,
    ) {
        $this->encoding = self::detectEncoding($body);
        $this->segments = self::computeSegments($body, $this->encoding);
    }

    public static function detectEncoding(string $body): string
    {
        // هر نویسهٔ غیر-ASCII (یا نویسهٔ فارسی) → UCS-2. Arabic-Indic نیز UCS-2.
        return preg_match('/[^\x20-\x7E]/u', $body) === 1 ? self::ENCODING_UCS2 : self::ENCODING_GSM7;
    }

    public static function computeSegments(string $body, string $encoding): int
    {
        $len = mb_strlen($body, 'UTF-8');
        if ($len <= 0) {
            return 0;
        }
        if ($encoding === self::ENCODING_UCS2) {
            return $len <= 70 ? 1 : (int) ceil($len / 67);
        }

        return $len <= 160 ? 1 : (int) ceil($len / 153);
    }
}
