<?php

declare(strict_types=1);

namespace Tavaan\Kits\CmsKit\Content;

/**
 * تعریف نوع‌محتوا — موجودیت تغییرناپذیر.
 *
 * هر نوع‌محتوا (post/page/media/block/menu-item) با کلید یکتا، نام و پرچم‌های
 * قابلیت (بدنه، خلاصه، تاکسونومی‌پذیری) توصیف می‌شود. کارخانهٔ نوع‌های پیش‌فرض
 * پنج نوع پایهٔ CMS را ارائه می‌دهد.
 */
final readonly class ContentType
{
    public function __construct(
        public string $key,
        public string $name,
        public string $description = '',
        public bool $hasBody = true,
        public bool $hasExcerpt = false,
        public bool $isTaxonomizable = true,
    ) {
    }

    public static function post(): self
    {
        return new self('post', 'نوشته', 'مطلب وبلاگی با بدنه، خلاصه و تاکسونومی', true, true, true);
    }

    public static function page(): self
    {
        return new self('page', 'برگه', 'برگهٔ ایستا با بدنه، بدون تاکسونومی', true, false, false);
    }

    public static function media(): self
    {
        return new self('media', 'رسانه', 'فایل رسانه‌ای با توضیح (خلاصه)، بدون بدنه', false, true, true);
    }

    public static function block(): self
    {
        return new self('block', 'بلوک', 'بلوک قابل‌استفادهٔ مجدد با بدنه', true, false, false);
    }

    public static function menuItem(): self
    {
        return new self('menu-item', 'آیتم منو', 'گره درختی منو', false, false, false);
    }
}
