<?php

declare(strict_types=1);

namespace Tavaan\Engines\ServerPort;

/**
 * شیء مقدار نشانی بستن — تغییرناپذیر.
 *
 * میزبان بستن را اعتبارسنجی و دامنهٔ آن (loopback/private/public) را تعیین
 * می‌کند. 0.0.0.0 و IPهای عمومی public؛ 127.0.0.1/::1/localhost loopback؛
 * 10/172.16/192.168 private. برای تفکیک سیاست بستن عمومی در برابر لوکال‌بک.
 */
final readonly class BindAddress
{
    public const SCOPE_LOOPBACK = 'loopback';
    public const SCOPE_PRIVATE = 'private';
    public const SCOPE_PUBLIC = 'public';

    public function __construct(public string $host)
    {
    }

    public function scope(): string
    {
        $h = strtolower($this->host);
        if ($h === 'localhost' || $h === '127.0.0.1' || $h === '::1') {
            return self::SCOPE_LOOPBACK;
        }
        if ($h === '0.0.0.0' || $h === '::' || $h === '*') {
            return self::SCOPE_PUBLIC;
        }
        if (filter_var($this->host, \FILTER_VALIDATE_IP) !== false) {
            $noPriv = filter_var($this->host, \FILTER_VALIDATE_IP, \FILTER_FLAG_NO_PRIV_RANGE | \FILTER_FLAG_NO_RES_RANGE);
            return $noPriv !== false ? self::SCOPE_PUBLIC : self::SCOPE_PRIVATE;
        }

        return self::SCOPE_PUBLIC;
    }

    public function isLoopback(): bool
    {
        return $this->scope() === self::SCOPE_LOOPBACK;
    }

    public function isPublic(): bool
    {
        return $this->scope() === self::SCOPE_PUBLIC;
    }
}
