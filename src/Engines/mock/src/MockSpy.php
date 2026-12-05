<?php

declare(strict_types=1);

namespace Tavaan\Engines\Mock;

/**
 * جاسوس ماک — فراخوانی‌ها را ثبت می‌کند.
 * استخراج‌شده از MockEngine تا فایل موتور تنها یک موجودیت داشته باشد (دروازهٔ ساختاری).
 */
final class MockSpy
{
    /** @var list<array{method:string, args:list<mixed>}> */
    public array $calls = [];

    public function __call(string $method, array $args): void
    {
        $this->calls[] = ['method' => $method, 'args' => $args];
    }
}
