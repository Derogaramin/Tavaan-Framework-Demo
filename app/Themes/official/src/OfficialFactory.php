<?php

declare(strict_types=1);

namespace Tavaan\Themes\Official;

final class OfficialFactory
{
    public static function create(): Official
    {
        return new Official();
    }
}
