<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianPost;

use Tavaan\Exception\InfrastructureException;

/** درایور پست ایران (شبیه‌سازی). */
final class IranPostDriver implements PostDriverContract
{
    public function name(): string
    {
        return 'iran-post';
    }

    public function track(string $trackingCode): array
    {
        if ($trackingCode === '') {
            InfrastructureException::raise('کد رهگیری خالی است — empty tracking code', []);
        }

        return ['status' => 'در حال ارسال', 'delivered' => false];
    }
}
