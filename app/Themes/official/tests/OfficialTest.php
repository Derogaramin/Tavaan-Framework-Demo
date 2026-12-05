<?php

declare(strict_types=1);

use Tavaan\Themes\Official\Exceptions\OfficialException;
use Tavaan\Themes\Official\Layout;
use Tavaan\Themes\Official\Official;
use Tavaan\Themes\Official\OfficialFactory;
use Tavaan\Themes\Official\Region;
use Tavaan\Themes\Official\ThemeBlock;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('Official بوت می‌شود و چیدمان پیش‌فرض دارد', function () use ($t): void {
        $u = OfficialFactory::create();
        $u->register();
        $u->boot();
        $t->assertTrue($u->isHealthy());
        $t->assertSame('default', $u->layout()->name);
        $t->assertTrue($u->layout()->hasRegion('header'));
        $t->assertTrue($u->layout()->hasRegion('main'));
        $t->assertTrue($u->layout()->hasRegion('sidebar'));
        $t->assertTrue($u->layout()->hasRegion('footer'));
        $u->shutdown();
    });

    $t->run('Official: مانیفست v0.2.0', function () use ($t): void {
        $m = OfficialFactory::create()->manifest();
        $t->assertSame('theme.official', $m->id);
        $t->assertSame('0.2.0', $m->version);
        $t->assertSame('تم رسمی', $m->persianName);
    });

    $t->run('Official: قرارگیری بلوک و رندر', function () use ($t): void {
        $u = OfficialFactory::create();
        $u->placeBlock(new ThemeBlock('logo', 'header', '<h1>تاوان</h1>'));
        $u->placeBlock(new ThemeBlock('post', 'main', '<article>سلام</article>'));
        $u->placeBlock(new ThemeBlock('about', 'footer', '<small>۱۴۰۴</small>'));
        $t->assertSame(3, $u->blockCount());
        $html = $u->render();
        $t->assertTrue(str_contains($html, '<h1>تاوان</h1>'));
        $t->assertTrue(str_contains($html, '<article>سلام</article>'));
        $t->assertTrue(str_contains($html, '<section class="region header">'));
    });

    $t->run('Official: بلوک غیرفعال و ناحیهٔ ناموجود نادیده/رد', function () use ($t): void {
        $u = OfficialFactory::create();
        $inactive = new ThemeBlock('x', 'main', '<p>hidden</p>', false);
        $u->placeBlock($inactive);
        $html = $u->render();
        $t->assertFalse(str_contains($html, 'hidden'));

        $t->expectException(OfficialException::class, static function () use ($u): void {
            $u->placeBlock(new ThemeBlock('y', 'nope', '<p/>'));
        }, 'قرارگیری در ناحیهٔ ناموجود باید رد شود');
    });

    $t->run('Official: چیدمان دلخواه با کارخانه', function () use ($t): void {
        $layout = new Layout('custom', [new Region('main')]);
        $u = OfficialFactory::createWithLayout($layout);
        $t->assertSame('custom', $u->layout()->name);
        $t->assertFalse($u->layout()->hasRegion('header'));
        $u->placeBlock(new ThemeBlock('b', 'main', '<p>ok</p>'));
        $t->assertTrue(str_contains($u->render(), '<p>ok</p>'));
    });
};
