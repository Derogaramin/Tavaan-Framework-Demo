<?php

declare(strict_types=1);

use Tavaan\Modules\Blog\Blog;
use Tavaan\Modules\Blog\BlogFactory;
use Tavaan\Modules\Blog\Domain\BlogEntity;
use Tavaan\Modules\Blog\Domain\BlogStatus;
use Tavaan\Modules\Blog\Exceptions\BlogException;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('Blog بوت می‌شود', function () use ($t): void {
        $u = BlogFactory::create();
        $u->register();
        $u->boot();
        $t->assertTrue($u->isHealthy());
        $u->shutdown();
    });

    $t->run('Blog: مانیفست v0.2.0 با persianName', function () use ($t): void {
        $m = BlogFactory::create()->manifest();
        $t->assertSame('module.blog', $m->id);
        $t->assertSame('0.2.0', $m->version);
        $t->assertSame('ماژول وبلاگ', $m->persianName);
    });

    $t->run('Blog: ساخت نوشته draft با slug خودکار', function () use ($t): void {
        $u = new Blog(clock: fn () => 1000.0);
        $p = $u->createPost('سلام دنیا', 'بدنهٔ نوشته.');
        $t->assertSame(BlogStatus::Draft, $p->status);
        $t->assertSame('سلام-دنیا', $p->slug);
        $t->assertSame(1, $p->id);
        $t->assertTrue($p->publishedAt === null);
    });

    $t->run('Blog: چرخهٔ draft→published→archived', function () use ($t): void {
        $u = new Blog(clock: fn () => 2000.0);
        $p = $u->createPost('نخستین', 'x');
        $pub = $u->publishPost($p->id);
        $t->assertSame(BlogStatus::Published, $pub->status);
        $t->assertSame(2000.0, $pub->publishedAt);
        $arch = $u->useCase()->archive($p->id);
        $t->assertSame(BlogStatus::Archived, $arch->status);
        $t->assertTrue($arch->publishedAt === null);
    });

    $t->run('Blog: انتقال غیرمجاز (archived→published) رد می‌شود', function () use ($t): void {
        $u = new Blog(clock: fn () => 3000.0);
        $p = $u->createPost('امتحان', 'y');
        $u->publishPost($p->id);
        $u->useCase()->archive($p->id);
        $t->expectException(BlogException::class, static function () use ($u, $p): void {
            $u->publishPost($p->id);
        }, 'انتقال archived → published باید رد شود');
    });

    $t->run('Blog: listPublished و findBySlug', function () use ($t): void {
        $u = new Blog(clock: fn () => 4000.0);
        $a = $u->createPost('نوشته اول', 'x');
        $u->publishPost($a->id);
        $u->createPost('نوشته دوم', 'y');
        $t->assertSame(1, count($u->useCase()->listPublished()));
        $found = $u->useCase()->findBySlug('نوشته-اول');
        $t->assertTrue($found !== null);
        $t->assertSame($a->id, $found->id);
    });

    $t->run('Blog: به‌روزرسانی عنوان و حذف نوشته', function () use ($t): void {
        $u = new Blog(clock: fn () => 5000.0);
        $p = $u->createPost('اصلی', 'x');
        $updated = $u->updatePostTitle($p->id, 'عنوان جدید');
        $t->assertSame('عنوان-جدید', $updated->slug);
        $t->assertTrue($u->useCase()->findBySlug('عنوان-جدید') !== null);
        $u->deletePost($p->id);
        $t->assertTrue($u->useCase()->findBySlug('عنوان-جدید') === null);
    });

    $t->run('Blog: تغییرناپذیری BlogEntity و slug خالی', function () use ($t): void {
        $e = new BlogEntity(1, 'عنوان', 'عنوان', 'بدنه', 'خلاصه', BlogStatus::Draft, 'admin', 1.0, null, 1.0);
        $e2 = $e->withTitle('عنوان جدید', 2.0);
        $t->assertTrue($e !== $e2);
        $t->assertSame('عنوان', $e->title);
        $t->assertSame('عنوان-جدید', $e2->slug);
        $t->assertSame('untitled', BlogEntity::slugify('   '));
    });
};
