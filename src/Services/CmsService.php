<?php

declare(strict_types=1);

namespace Tavaan\Services;

use Tavaan\Manifest\DocId;

/**
 * سرویس مدیریت محتوا (CMS) — مستندات: 03-سرویس‌ها/01-مدیریت-محتوا.
 * قالب‌نوع Service (Type0104)، شناسهٔ DOC-SVC-01.
 */
final class CmsService implements Service
{
    private bool $booted = false;

    public function id(): string
    {
        return 'service.cms';
    }

    public function name(): string
    {
        return 'Tavaan CMS';
    }

    public function version(): string
    {
        return '1.0.0';
    }

    public function boot(): void
    {
        $this->booted = true;
    }

    public function isBooted(): bool
    {
        return $this->booted;
    }

    public function docId(): string
    {
        return DocId::forService(1);
    }

    /** @return array{type:string, payload:array<string, mixed>} */
    public function publishContent(int $id, string $title): array
    {
        return ['type' => 'cms.content.published', 'payload' => ['id' => $id, 'title' => $title]];
    }
}
