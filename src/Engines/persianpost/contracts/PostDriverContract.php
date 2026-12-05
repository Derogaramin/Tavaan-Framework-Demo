<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianPost;

/** قرارداد درایور پست ایرانی — انتزاع‌پذیر. */
interface PostDriverContract
{
    public function name(): string;

    /** @return array{status:string, delivered:bool} */
    public function track(string $trackingCode): array;
}
