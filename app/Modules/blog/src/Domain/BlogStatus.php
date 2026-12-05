<?php

declare(strict_types=1);

namespace Tavaan\Modules\Blog\Domain;

/**
 * وضعیت چرخهٔ عمر نوشتهٔ وبلاگ — ساده‌تر از cms (بدون مرحلهٔ pending).
 *
 * جریان: draft → published → archived. بازگشت‌ها: published → draft، archived → draft.
 */
enum BlogStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Archived = 'archived';

    public function persianLabel(): string
    {
        return match ($this) {
            self::Draft => 'پیش‌نویس',
            self::Published => 'منتشرشده',
            self::Archived => 'بایگانی‌شده',
        };
    }

    public function isPublic(): bool
    {
        return $this === self::Published;
    }

    /** آیا انتقال به وضعیت هدف مجاز است؟ (کلیدهای رشته‌ای — enum case کلید آرایه نیست) */
    public function canTransitionTo(self $target): bool
    {
        $allowed = [
            'draft' => ['published', 'archived'],
            'published' => ['archived', 'draft'],
            'archived' => ['draft'],
        ];

        return in_array($target->value, $allowed[$this->value] ?? [], true);
    }
}
