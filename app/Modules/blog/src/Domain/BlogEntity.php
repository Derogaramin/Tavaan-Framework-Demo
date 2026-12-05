<?php

declare(strict_types=1);

namespace Tavaan\Modules\Blog\Domain;

final readonly class BlogEntity
{
    public function __construct(public int $id, public string $name) {}
}
