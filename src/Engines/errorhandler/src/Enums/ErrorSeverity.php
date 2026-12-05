<?php

declare(strict_types=1);

namespace Tavaan\Engines\ErrorHandler\Enums;

/**
 * شدت خطای خام PHP — enum بومی.
 */
enum ErrorSeverity: string
{
    case Error = 'error';
    case Warning = 'warning';
    case Notice = 'notice';
    case Deprecated = 'deprecated';
    case Unknown = 'unknown';

    public static function fromInt(int $severity): self
    {
        return match (true) {
            ($severity & \E_ERROR) !== 0      => self::Error,
            ($severity & \E_WARNING) !== 0    => self::Warning,
            ($severity & \E_NOTICE) !== 0     => self::Notice,
            ($severity & \E_DEPRECATED) !== 0 => self::Deprecated,
            default                           => self::Unknown,
        };
    }

    /** برچسب دوزبانه برای پیام خطا. */
    public function label(): string
    {
        return match ($this) {
            self::Error      => 'خطا (error)',
            self::Warning    => 'هشدار (warning)',
            self::Notice     => 'توجه (notice)',
            self::Deprecated => 'منسوخ (deprecated)',
            self::Unknown    => 'خطای ناشناخته',
        };
    }
}
