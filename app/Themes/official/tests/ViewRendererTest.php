<?php

declare(strict_types=1);

use Tavaan\Modules\Blog\Blog;
use Tavaan\Themes\Official\Exceptions\OfficialException;
use Tavaan\Themes\Official\View\ViewRenderer;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $viewsDir = __DIR__ . '/../views';

    $t->run('ViewRenderer: رندر home در چیدمان تم', function () use ($t, $viewsDir): void {
        $r = new ViewRenderer($viewsDir);
        $html = $r->render('home');
        $t->assertTrue(str_contains($html, 'خوش آمدید به تاوان'));
        $t->assertTrue(str_contains($html, '<section class="region main">'));
        $t->assertTrue(str_contains($html, '<strong>تاوان</strong>'), 'باید لوگوی header را داشته باشد');
    });

    $t->run('ViewRenderer: رندر posts با دادهٔ نوشته‌ها', function () use ($t, $viewsDir): void {
        $r = new ViewRenderer($viewsDir);
        $blog = new Blog(clock: fn () => 1.0);
        $p = $blog->createPost('تست نمایش', 'بدنه');
        $html = $r->render('posts', ['posts' => [$p]]);
        $t->assertTrue(str_contains($html, 'تست نمایش'));
        $t->assertTrue(str_contains($html, '/posts/'));
    });

    $t->run('ViewRenderer: رندر post با slug و null', function () use ($t, $viewsDir): void {
        $r = new ViewRenderer($viewsDir);
        $blog = new Blog(clock: fn () => 1.0);
        $p = $blog->createPost('جزئیات', 'بدنهٔ کامل');
        $html = $r->render('post', ['post' => $p]);
        $t->assertTrue(str_contains($html, 'جزئیات'));
        $t->assertTrue(str_contains($html, 'بدنهٔ کامل'));
        $empty = $r->render('post', ['post' => null]);
        $t->assertTrue(str_contains($empty, 'نوشته یافت نشد'));
    });

    $t->run('ViewRenderer: renderPage سند HTML کامل RTL', function () use ($t, $viewsDir): void {
        $r = new ViewRenderer($viewsDir);
        $html = $r->renderPage('about');
        $t->assertTrue(str_contains($html, '<!doctype html>'));
        $t->assertTrue(str_contains($html, 'dir="rtl"'));
        $t->assertTrue(str_contains($html, 'viewport'));
    });

    $t->run('ViewRenderer: ویو ناموجود رد می‌شود', function () use ($t, $viewsDir): void {
        $r = new ViewRenderer($viewsDir);
        $t->expectException(OfficialException::class, static function () use ($r): void {
            $r->render('nope-xyz');
        }, 'ویو ناموجود باید رد شود');
    });
};
