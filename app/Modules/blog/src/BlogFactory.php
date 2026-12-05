<?php

declare(strict_types=1);

namespace Tavaan\Modules\Blog;

/**
 * کارخانهٔ ماژول وبلاگ — ساخت نمونه با ساعت قابل‌تزریق برای تست قطعی.
 */
final class BlogFactory
{
    public static function create(): Blog
    {
        return new Blog();
    }

    public static function createWithClock(?\Closure $clock): Blog
    {
        return new Blog($clock);
    }
}
