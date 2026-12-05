<?php

declare(strict_types=1);

use Tavaan\Kits\CmsKit\CmsKit;
use Tavaan\Kits\CmsKit\CmsKitFactory;
use Tavaan\Kits\CmsKit\Content\Block;
use Tavaan\Kits\CmsKit\Content\ContentEntry;
use Tavaan\Kits\CmsKit\Content\ContentStatus;
use Tavaan\Kits\CmsKit\Content\ContentType;
use Tavaan\Kits\CmsKit\Content\MenuItem;
use Tavaan\Kits\CmsKit\Content\TaxonomyTerm;
use Tavaan\Kits\CmsKit\Enums\CmsKitType;
use Tavaan\Kits\CmsKit\Exceptions\CmsKitException;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('CmsKit بوت می‌شود و ۵ نوع پیش‌فرض ثبت می‌کند', function () use ($t): void {
        $u = CmsKitFactory::create();
        $u->register();
        $u->boot();
        $t->assertTrue($u->isHealthy());
        $t->assertSame(5, $u->contentTypeRegistry()->count());
        foreach (['post', 'page', 'media', 'block', 'menu-item'] as $k) {
            $t->assertTrue($u->contentTypeRegistry()->has($k));
        }
        $t->assertSame('رسانه', $u->contentTypeRegistry()->get('media')->name);
        $u->shutdown();
    });

    $t->run('CmsKit: مانیفست با persianName و نسخهٔ ۰.۲.۰', function () use ($t): void {
        $u = CmsKitFactory::create();
        $m = $u->manifest();
        $t->assertSame('kit.cms-kit', $m->id);
        $t->assertSame('0.2.0', $m->version);
        $t->assertSame('کیت مدیریت محتوا', $m->persianName);
    });

    $t->run('CmsKit: ساخت ورودی draft با slug خودکار و خلاصه', function () use ($t): void {
        $u = new CmsKit(clock: fn () => 1000.0);
        $u->boot();
        $e = $u->createEntry('post', 'سلام دنیا', 'بدنهٔ نوشته برای آزمون.');
        $t->assertSame(ContentStatus::Draft, $e->status);
        $t->assertSame('post', $e->typeKey);
        $t->assertSame('سلام-دنیا', $e->slug);
        $t->assertSame(1000.0, $e->createdAt);
        $t->assertTrue($e->publishedAt === null);
        $t->assertSame(1, $u->repository()->count());
    });

    $t->run('CmsKit: چرخهٔ انتشار draft→published→archived→draft', function () use ($t): void {
        $u = new CmsKit(clock: fn () => 2000.0);
        $u->boot();
        $e = $u->createEntry('page', 'دربارهٔ ما', 'محتوای برگه.');
        $pub = $u->publish($e->id);
        $t->assertSame(ContentStatus::Published, $pub->status);
        $t->assertSame(2000.0, $pub->publishedAt);
        $arch = $u->publisher()->archive($e->id);
        $t->assertSame(ContentStatus::Archived, $arch->status);
        $t->assertTrue($arch->publishedAt === null);
        $restored = $u->publisher()->unpublish($e->id);
        $t->assertSame(ContentStatus::Draft, $restored->status);
    });

    $t->run('CmsKit: پرس‌وجوی مخزن (type/status/slug)', function () use ($t): void {
        $u = new CmsKit(clock: fn () => 3000.0);
        $u->boot();
        $a = $u->createEntry('post', 'نوشته اول', 'x');
        $u->publish($a->id);
        $u->createEntry('post', 'نوشته دوم', 'y');
        $t->assertSame(2, count($u->repository()->findByType('post')));
        $t->assertSame(1, count($u->repository()->findByStatus(ContentStatus::Published)));
        $t->assertSame(1, count($u->repository()->findByStatus(ContentStatus::Draft)));
        $found = $u->repository()->findBySlug('post', 'نوشته-اول');
        $t->assertTrue($found !== null);
        $t->assertSame($a->id, $found->id);
    });

    $t->run('CmsKit: انتقال غیرمجاز (draft→archived) رد می‌شود', function () use ($t): void {
        $u = new CmsKit(clock: fn () => 4000.0);
        $u->boot();
        $e = $u->createEntry('post', 'امتحان', 'z');
        $t->expectException(CmsKitException::class, static function () use ($u, $e): void {
            $u->publisher()->archive($e->id);
        }, 'انتقال draft → archived باید رد شود');
    });

    $t->run('CmsKit: نوع تکراری و نوع ناشناخته در رجیستر رد می‌شود', function () use ($t): void {
        $u = CmsKitFactory::create();
        $u->boot();
        $reg = $u->contentTypeRegistry();
        $t->expectException(CmsKitException::class, static function () use ($reg): void {
            $reg->register(ContentType::post());
        }, 'ثبت نوع تکراری باید رد شود');
        $t->expectException(CmsKitException::class, static function () use ($reg): void {
            $reg->get('nope');
        }, 'بازخوانی نوع ناشناخته باید رد شود');
    });

    $t->run('CmsKit: ساخت ورودی با نوع ثبت‌نشده رد می‌شود', function () use ($t): void {
        $u = CmsKitFactory::create();
        $u->boot();
        $t->expectException(CmsKitException::class, static function () use ($u): void {
            $u->createEntry('unknown', 'x', 'y');
        }, 'ساخت ورودی با نوع ثبت‌نشده باید رد شود');
    });

    $t->run('CmsKit: تغییرناپذیری ContentEntry و Value Objectهای محتوا', function () use ($t): void {
        $e = new ContentEntry('id1', 'post', 'عنوان', 'عنوان', 'بدنه', 'خلاصه', ContentStatus::Draft, 'admin', 1.0, null, 1.0);
        $e2 = $e->withTitle('عنوان جدید', 2.0);
        $t->assertTrue($e !== $e2);
        $t->assertSame('عنوان', $e->title);
        $t->assertSame('عنوان جدید', $e2->title);
        $t->assertSame('عنوان-جدید', $e2->slug);

        $cat = TaxonomyTerm::category('فناوری');
        $t->assertTrue($cat->isCategory());
        $t->assertSame('فناوری', $cat->term);
        $tag = TaxonomyTerm::tag('php');
        $t->assertTrue($tag->isTag());

        $mi = new MenuItem('m1', 'خانه', '/', 0);
        $t->assertTrue($mi->isRoot());

        $blk = new Block('b1', 'sidebar', 'تبلیغ', 'محتوای بلوک');
        $t->assertTrue($blk->isPlacedIn('sidebar'));
        $t->assertFalse($blk->isPlacedIn('footer'));
    });

    $t->run('CmsKit: variant از طریق کارخانه و slug خالی', function () use ($t): void {
        $u = CmsKitFactory::createVariant(CmsKitType::Headless);
        $t->assertTrue($u instanceof CmsKit);
        $t->assertSame('بدون‌رابط (Headless)', CmsKitType::Headless->persianLabel());
        $t->assertSame('untitled', ContentEntry::slugify('   '));
        $t->assertSame('untitled', ContentEntry::slugify('!!!???'));
    });
};
