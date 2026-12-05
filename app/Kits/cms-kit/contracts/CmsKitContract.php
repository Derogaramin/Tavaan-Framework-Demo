<?php

declare(strict_types=1);

namespace Tavaan\Kits\CmsKit;

use Tavaan\Kits\CmsKit\Content\ContentEntry;
use Tavaan\Kits\CmsKit\Registry\ContentTypeRegistry;
use Tavaan\Kits\CmsKit\Repository\ContentRepository;
use Tavaan\Kits\CmsKit\Service\Publisher;

/**
 * قرارداد اختصاصی کیت CMS — توانمندی‌های مدیریت محتوای Tavaan.
 *
 * کیت سه لایه ارائه می‌دهد:
 *  - رجیستر نوع‌محتوا (ContentTypeRegistry): تعریف انواع محتوای قابل‌مدیریت.
 *  - مخزن محتوا (ContentRepository): ذخیره و پرس‌وجوی ورودی‌های محتوا.
 *  - انتشاردهنده (Publisher): چرخهٔ وضعیت draft→pending→published→archived.
 */
interface CmsKitContract
{
    public function contentTypeRegistry(): ContentTypeRegistry;

    public function repository(): ContentRepository;

    public function publisher(): Publisher;

    /** ساخت ورودی محتوا با وضعیت پیش‌فرض draft. */
    public function createEntry(string $typeKey, string $title, string $body, string $author = 'system'): ContentEntry;

    /** انتشار فوری یک ورودی (draft/pending → published). */
    public function publish(string $entryId): ContentEntry;
}
