<?php

declare(strict_types=1);

use Tavaan\Kits\CmsKit\Content\Block as CmsBlock;
use Tavaan\Themes\Official\Integration\CmsBlockAdapter;
use Tavaan\Themes\Official\OfficialFactory;
use Tavaan\Themes\Official\ThemeBlock;
use Tavaan\Tests\TestRunner;

return static function (TestRunner $t): void {
    $t->run('CmsBlockAdapter: نگاشت بلوک cms به ThemeBlock', function () use ($t): void {
        $cmsBlock = new CmsBlock('hero', 'header', 'هویت', '<h1>تاوان</h1>');
        $tb = CmsBlockAdapter::toThemeBlock($cmsBlock);
        $t->assertSame('hero', $tb->key);
        $t->assertSame('header', $tb->region);
        $t->assertSame('<h1>تاوان</h1>', $tb->html);
        $t->assertTrue($tb->isActive);
    });

    $t->run('CmsBlockAdapter: نگاشت دسته‌ای و قرارگیری در تم', function () use ($t): void {
        $cmsBlocks = [
            new CmsBlock('logo', 'header', 'هویت', '<strong>تاوان</strong>'),
            new CmsBlock('copy', 'footer', 'کپی‌رایت', '<small>۱۴۰۴</small>'),
            new CmsBlock('off', 'main', 'غیرفعال', '<p>x</p>', false),
        ];
        $themeBlocks = CmsBlockAdapter::toThemeBlocks($cmsBlocks);
        $t->assertSame(3, count($themeBlocks));
        $t->assertTrue($themeBlocks[0] instanceof ThemeBlock);

        $theme = OfficialFactory::create();
        foreach ($themeBlocks as $tb) {
            $theme->placeBlock($tb);
        }
        $html = $theme->render();
        $t->assertTrue(str_contains($html, '<strong>تاوان</strong>'));
        $t->assertTrue(str_contains($html, '<small>۱۴۰۴</small>'));
        $t->assertFalse(str_contains($html, '<p>x</p>'), 'بلوک غیرفعال نباید رندر شود');
    });
};
