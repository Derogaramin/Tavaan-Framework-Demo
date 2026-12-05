<?php

declare(strict_types=1);

namespace Tavaan\Engines\Uuid;

/**
 * قرارداد اختصاصی موتور UUID.
 */
interface UuidContract
{
    public function v4(): string;

    public function isValid(string $uuid): bool;
}
