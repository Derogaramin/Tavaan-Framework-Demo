<?php

declare(strict_types=1);

use Tavaan\Tests\DemoSeeder;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('DemoSeeder: بذر ۲ نوشتهٔ منتشرشده + همگام‌سازی cms + رندر تم', function () use ($t): void {
        $data = DemoSeeder::seed();
        $t->assertSame(2, count($data['posts']), 'باید ۲ نوشتهٔ منتشرشده باشد');
        $t->assertSame(2, $data['cms']->count(), 'باید ۲ ورودی در cms همگام شده باشد');
        $t->assertSame(2, count($data['blog']->useCase()->listPublished()), 'بلاگ باید ۲ منتشرشده داشته باشد');
        $t->assertTrue(str_contains($data['html'], '<strong>تاوان</strong>'), 'رندر باید لوگو را داشته باشد');
        $t->assertTrue(str_contains($data['html'], '<small>۱۴۰۴ — تاوان</small>'), 'رندر باید کپی‌رایت را داشته باشد');
    });

    $t->run('DemoSeeder: نوشته‌های پیش‌نویس منتشر نشده‌اند', function () use ($t): void {
        $data = DemoSeeder::seed();
        // فقط ۲ نوشته منتشرشده‌اند؛ سومی پیش‌نویس است و در listPublished نیست.
        $published = $data['blog']->useCase()->listPublished();
        $titles = array_map(static fn ($p): string => $p->title, $published);
        $t->assertFalse(in_array('پیش‌نویس داخلی', $titles, true), 'پیش‌نویس نباید منتشرشده باشد');
    });
};
