<?php

declare(strict_types=1);

use Tavaan\Kits\CmsKit\Content\ContentStatus;
use Tavaan\Kits\CmsKit\Repository\ContentRepository;
use Tavaan\Modules\Blog\Blog;
use Tavaan\Modules\Blog\Integration\BlogCmsBridge;
use Tavaan\Modules\Blog\Domain\BlogStatus;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('BlogCmsBridge: همگام‌سازی نوشتهٔ blog به cms', function () use ($t): void {
        $cms = new ContentRepository();
        $bridge = new BlogCmsBridge($cms, clock: fn () => 1000.0);
        $blog = new Blog(clock: fn () => 1000.0);
        $post = $blog->createPost('یادداشت یکپارچه‌سازی', 'بدنهٔ نوشته.');

        $entry = $bridge->syncToCms($post);
        $t->assertSame('post', $entry->typeKey);
        $t->assertSame('blog-1', $entry->id);
        $t->assertSame(ContentStatus::Draft, $entry->status);
        $t->assertSame(1, $cms->count());
        $t->assertTrue($cms->findBySlug('post', $post->slug) !== null);
    });

    $t->run('BlogCmsBridge: همگام‌سازی مجدد، ورودی موجود را به‌روز می‌کند (نه تکراری)', function () use ($t): void {
        $cms = new ContentRepository();
        $bridge = new BlogCmsBridge($cms, clock: fn () => 2000.0);
        $blog = new Blog(clock: fn () => 2000.0);
        $post = $blog->createPost('دوباره', 'x');
        $bridge->syncToCms($post);
        // انتشار در blog سپس همگام‌سازی مجدد → وضعیت cms باید published شود.
        $published = $blog->publishPost($post->id);
        $updated = $bridge->syncToCms($published);
        $t->assertSame(1, $cms->count(), 'باید همان ورودی به‌روز شود، نه ورودی جدید');
        $t->assertSame(ContentStatus::Published, $updated->status);
    });

    $t->run('BlogCmsBridge: بازخوانی نوشته از cms (fetchFromCms)', function () use ($t): void {
        $cms = new ContentRepository();
        $bridge = new BlogCmsBridge($cms, clock: fn () => 3000.0);
        $blog = new Blog(clock: fn () => 3000.0);
        $post = $blog->createPost('بازگشت', 'محتوا');
        $bridge->syncToCms($post);

        $restored = $bridge->fetchFromCms($post->slug);
        $t->assertTrue($restored !== null);
        $t->assertSame($post->id, $restored->id);
        $t->assertSame($post->title, $restored->title);
        $t->assertSame(BlogStatus::Draft, $restored->status);
        $t->assertTrue($bridge->fetchFromCms('nope-slug-xyz') === null);
    });
};
