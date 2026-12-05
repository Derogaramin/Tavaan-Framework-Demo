<?php

declare(strict_types=1);

namespace Tavaan\Kits\CmsKit\Content;

/**
 * ورودی محتوا — موجودیت تغییرناپذیر (Value Object غنی).
 *
 * شناسه یکتا، slug خودکار از روی عنوان، وضعیت از چرخهٔ ContentStatus.
 * به‌جای setter، متدهای withX نسخهٔ جدید با تغییر برمی‌گردانند (immutability).
 */
final readonly class ContentEntry
{
    public function __construct(
        public string $id,
        public string $typeKey,
        public string $title,
        public string $slug,
        public string $body,
        public string $excerpt,
        public ContentStatus $status,
        public string $author,
        public float $createdAt,
        public ?float $publishedAt,
        public float $updatedAt,
    ) {
    }

    /** نسخهٔ جدید با وضعیت دیگر (publishedAt فقط در حالت منتشرشده تنظیم می‌شود). */
    public function withStatus(ContentStatus $status, float $at): self
    {
        return new self(
            $this->id, $this->typeKey, $this->title, $this->slug, $this->body, $this->excerpt,
            $status, $this->author, $this->createdAt,
            $status->isPublic() ? ($this->publishedAt ?? $at) : null,
            $at,
        );
    }

    /** نسخهٔ جدید با عنوان متفاوت (slug نیز به‌روز می‌شود). */
    public function withTitle(string $title, float $at): self
    {
        return new self(
            $this->id, $this->typeKey, $title, self::slugify($title), $this->body, $this->excerpt,
            $this->status, $this->author, $this->createdAt, $this->publishedAt, $at,
        );
    }

    /** نسخهٔ جدید با بدنه/خلاصهٔ ویرایش‌شده. */
    public function withBody(string $body, string $excerpt, float $at): self
    {
        return new self(
            $this->id, $this->typeKey, $this->title, $this->slug, $body, $excerpt,
            $this->status, $this->author, $this->createdAt, $this->publishedAt, $at,
        );
    }

    /** تولید slug ساده و خودکار از روی عنوان (بدون وابستگی به موتور بیرونی). */
    public static function slugify(string $title): string
    {
        $s = trim($title);
        $s = preg_replace('/\s+/u', '-', $s) ?? '';
        $s = preg_replace('/[^\p{L}\p{N}-]+/u', '', $s) ?? '';
        $slug = $s !== '' ? strtolower($s) : 'untitled';

        return $slug;
    }
}
