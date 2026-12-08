<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianPost;

/** قرارداد درایور پست ایرانی — انتزاع‌پذیر. */
interface PostDriverContract
{
    public function name(): string;

    public function track(string $trackingCode): TrackingResult;

    public function calculatePostage(int $weightGrams, string $serviceType, string $originPostal, string $destPostal): PostageQuote;
}
