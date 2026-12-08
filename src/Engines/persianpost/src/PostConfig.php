<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianPost;

/**
 * پیکربندی درایور پست — baseUrl و token از SecretEngine.
 */
final readonly class PostConfig
{
    public function __construct(
        public string $name,
        public string $baseUrl,
        public string $token,
    ) {
    }
}
