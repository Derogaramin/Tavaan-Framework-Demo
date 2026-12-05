<?php

declare(strict_types=1);

namespace Tavaan\Services\PaymentGateway\Enums;

/**
 * وضعیت پرداخت — چرخهٔ درخواست/تأیید.
 */
enum PaymentStatus: string
{
    case Pending = 'pending';
    case Success = 'success';
    case Failed = 'failed';
    case Verified = 'verified';

    public function persianLabel(): string
    {
        return match ($this) {
            self::Pending => 'در انتظار',
            self::Success => 'موفق',
            self::Failed => 'ناموفق',
            self::Verified => 'تأییدشده',
        };
    }
}
