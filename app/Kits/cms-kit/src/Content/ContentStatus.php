<?php

declare(strict_types=1);

namespace Tavaan\Kits\CmsKit\Content;

/**
 * وضعیت چرخهٔ عمر محتوا — کیت CMS، ساختار جدید.md بخش ۱۹.
 *
 * جریان مجاز انتشار: draft → pending → published → archived.
 * بازگشت‌های مجاز: published → draft (ویرایش مجدد)، archived → draft (بازیابی).
 */
enum ContentStatus: string
{
    case Draft = 'draft';
    case Pending = 'pending';
    case Published = 'published';
    case Archived = 'archived';

    /** برچسب دوزبانهٔ وضعیت. */
    public function persianLabel(): string
    {
        return match ($this) {
            self::Draft => 'پیش‌نویس',
            self::Pending => 'در انتظار بازبینی',
            self::Published => 'منتشرشده',
            self::Archived => 'بایگانی‌شده',
        };
    }

    /** آیا ورودی در این وضعیت برای عموم قابل‌مشاهده است؟ */
    public function isPublic(): bool
    {
        return $this === self::Published;
    }

    /** آیا انتقال از این وضعیت به وضعیت هدف مجاز است؟ */
    public function canTransitionTo(self $target): bool
    {
        // مقادیر رشته‌ای به‌عنوان کلید — enum caseها در PHP کلید آرایه نیستند.
        $allowed = [
            'draft' => ['pending', 'published'],
            'pending' => ['published', 'draft'],
            'published' => ['archived', 'draft'],
            'archived' => ['draft'],
        ];

        return in_array($target->value, $allowed[$this->value] ?? [], true);
    }
}
