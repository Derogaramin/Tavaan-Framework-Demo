<?php

declare(strict_types=1);

namespace Tavaan\Kits\CmsKit\Content;

/**
 * ترم تاکسونومی — جفت تغییرناپذیر (واژگان، ترم).
 *
 * واژگان نمونه: category (درختی با parentId)، tag (تخت). هر ترم slug یکتا
 * در واژگان خود دارد که از روی نام ترم ساخته می‌شود.
 */
final readonly class TaxonomyTerm
{
    public function __construct(
        public string $vocabulary,
        public string $term,
        public string $slug,
        public ?string $parentId = null,
    ) {
    }

    public static function category(string $name, ?string $parentId = null): self
    {
        return new self('category', $name, ContentEntry::slugify($name), $parentId);
    }

    public static function tag(string $name): self
    {
        return new self('tag', $name, ContentEntry::slugify($name));
    }

    public function isCategory(): bool
    {
        return $this->vocabulary === 'category';
    }

    public function isTag(): bool
    {
        return $this->vocabulary === 'tag';
    }
}
