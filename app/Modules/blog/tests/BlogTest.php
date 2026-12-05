<?php

declare(strict_types=1);

use Tavaan\Modules\Blog\Blog;
use Tavaan\Modules\Blog\BlogFactory;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('Blog بوت می‌شود', function () use ($t): void {
        $u = BlogFactory::create();
        $u->register(); $u->boot();
        $t->assertTrue($u->isHealthy());
        $u->shutdown();
    });
};
