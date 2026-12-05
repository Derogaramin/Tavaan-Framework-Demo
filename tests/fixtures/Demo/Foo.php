<?php

declare(strict_types=1);

namespace Tavaan\Tests\Fixtures\Demo;

/** فیکسچر تست بارگذار بومی (گام ۲). */
final class Foo
{
    public function hello(): string
    {
        return 'سلام از فیکسچر — hello from fixture';
    }
}
