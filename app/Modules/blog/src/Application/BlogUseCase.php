<?php

declare(strict_types=1);

namespace Tavaan\Modules\Blog\Application;

use Tavaan\Modules\Blog\Domain\BlogEntity;

final class BlogUseCase
{
    public function create(int $id, string $name): BlogEntity
    {
        return new BlogEntity($id, $name);
    }
}
