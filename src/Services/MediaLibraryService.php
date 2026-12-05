<?php

declare(strict_types=1);

namespace Tavaan\Services;

use Tavaan\Manifest\DocId;

/**
 * سرویس کتابخانهٔ رسانه — مستندات: 03-سرویس‌ها/03-کتابخانه-رسانه.
 * قالب‌نوع Service (Type0104)، شناسهٔ DOC-SVC-03.
 */
final class MediaLibraryService implements Service
{
    private bool $booted = false;

    public function id(): string
    {
        return 'service.media-library';
    }

    public function name(): string
    {
        return 'Tavaan Media Library';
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
        return DocId::forService(3);
    }

    /** @return array{type:string, payload:array<string, mixed>} */
    public function uploadAsset(int $assetId, string $mime): array
    {
        return ['type' => 'media.asset.uploaded', 'payload' => ['id' => $assetId, 'mime' => $mime]];
    }
}
