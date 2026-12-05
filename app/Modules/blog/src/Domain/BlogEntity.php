<?php

declare(strict_types=1);

namespace Tavaan\Modules\Blog\Domain;

/**
 * موجودیت نوشتهٔ وبلاگ — تغییرناپذیر (readonly Value Object غنی).
 *
 * شناسهٔ عددی (متوالی)، slug خودکار از روی عنوان، وضعیت از BlogStatus.
 * تغییرات با متدهای withX نسخهٔ جدید برمی‌گردانند (immutability).
 */
final readonly class BlogEntity
{
    public function __construct(
        public int $id,
        public string $title,
        public string $slug,
        public string $body,
        public string $excerpt,
        public BlogStatus $status,
        public string $author,
        public float $createdAt,
        public ?float $publishedAt,
        public float $updatedAt,
    ) {
    }

    /** نسخهٔ جدید با وضعیت دیگر (publishedAt فقط در حالت منتشرشده تنظیم می‌شود). */
    public function withStatus(BlogStatus $status, float $at): self
    {
        return new self(
            $this->id, $this->title, $this->slug, $this->body, $this->excerpt,
            $status, $this->author, $this->createdAt,
            $status->isPublic() ? ($this->publishedAt ?? $at) : null,
            $at,
        );
    }

    /** نسخهٔ جدید با عنوان متفاوت (slug نیز به‌روز می‌شود). */
    public function withTitle(string $title, float $at): self
    {
        return new self(
            $this->id, $title, self::slugify($title), $this->body, $this->excerpt,
            $this->status, $this->author, $this->createdAt, $this->publishedAt, $at,
        );
    }

    /** تولید slug ساده و خودکار از روی عنوان (بدون وابستگی به موتور بیرونی). */
    public static function slugify(string $title): string
    {
        $s = trim($title);
        $s = preg_replace('/\s+/u', '-', $s) ?? '';
        $s = preg_replace('/[^\p{L}\p{N}-]+/u', '', $s) ?? '';

        return $s !== '' ? strtolower($s) : 'untitled';
    }
}
