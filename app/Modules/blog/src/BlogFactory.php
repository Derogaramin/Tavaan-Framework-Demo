<?php

declare(strict_types=1);

namespace Tavaan\Modules\Blog;

final class BlogFactory
{
    public static function create(): Blog
    {
        return new Blog();
    }
}
