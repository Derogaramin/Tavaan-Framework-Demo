<?php

declare(strict_types=1);

namespace Tavaan\Tests;

use Tavaan\Kits\CmsKit\Content\Block as CmsBlock;
use Tavaan\Kits\CmsKit\Repository\ContentRepository;
use Tavaan\Modules\Blog\Blog;
use Tavaan\Modules\Blog\Integration\BlogCmsBridge;
use Tavaan\Themes\Official\Integration\CmsBlockAdapter;
use Tavaan\Themes\Official\OfficialFactory;

/**
 * کاشندهٔ دادهٔ نمایشی (فاز ۵ نقشه‌راه) — بذر هم‌افزایی cms + blog + official.
 *
 * سه واحد را راه‌اندازی و به هم متصل می‌کند: نوشته‌های وبلاگ می‌سازد، برخی را
 * منتشر می‌کند، آن‌ها را به مخزن cms همگام می‌کند (BlogCmsBridge)، بلوک‌های
 * cms را در تم official قرار می‌دهد (CmsBlockAdapter) و خروجی رندر را برمی‌گرداند.
 */
final class DemoSeeder
{
    /** @return array{blog:Blog, cms:ContentRepository, theme:mixed, bridge:BlogCmsBridge, posts:list<mixed>, html:string} */
    public static function seed(): array
    {
        $clock = fn () => 1700000000.0;
        $blog = new Blog(clock: $clock);
        $blog->register();
        $blog->boot();
        $cms = new ContentRepository();
        $bridge = new BlogCmsBridge($cms, clock: $clock);
        $theme = OfficialFactory::create();
        $theme->register();
        $theme->boot();

        // نوشته‌های نمایشی (دو منتشرشده + یک پیش‌نویس)
        $draft1 = $blog->createPost('به تاوان خوش آمدید', 'معرفی پروژهٔ فریمورک تاوان.', 'editor');
        $draft2 = $blog->createPost('یادداشت انتشار نسخه ۰.۲', 'جزئیات انتشار و نقشهٔ راه.', 'editor');
        $blog->createPost('پیش‌نویس داخلی', 'این نوشته هنوز منتشر نشده است.', 'admin');

        $published = [$blog->publishPost($draft1->id), $blog->publishPost($draft2->id)];

        // همگام‌سازی نوشته‌های منتشرشده با مخزن cms
        foreach ($published as $p) {
            $bridge->syncToCms($p);
        }

        // بلوک‌های cms → تم official و رندر
        $theme->placeBlock(CmsBlockAdapter::toThemeBlock(
            new CmsBlock('logo', 'header', 'هویت', '<strong>تاوان</strong>'),
        ));
        $theme->placeBlock(CmsBlockAdapter::toThemeBlock(
            new CmsBlock('copy', 'footer', 'کپی‌رایت', '<small>۱۴۰۴ — تاوان</small>'),
        ));
        $html = $theme->render();

        return [
            'blog' => $blog,
            'cms' => $cms,
            'theme' => $theme,
            'bridge' => $bridge,
            'posts' => $published,
            'html' => $html,
        ];
    }
}
