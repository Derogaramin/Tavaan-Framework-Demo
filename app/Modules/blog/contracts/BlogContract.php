<?php

declare(strict_types=1);

namespace Tavaan\Modules\Blog;

use Tavaan\Modules\Blog\Application\BlogUseCase;
use Tavaan\Modules\Blog\Domain\BlogEntity;

/**
 * قرارداد اختصاصی ماژول وبلاگ — توانمندی‌های مدیریت نوشته.
 */
interface BlogContract
{
    public function useCase(): BlogUseCase;

    /** ساخت نوشته با وضعیت پیش‌فرض draft. */
    public function createPost(string $title, string $body, string $author = 'system'): BlogEntity;

    /** انتشار فوری یک نوشته (draft → published). */
    public function publishPost(int $id): BlogEntity;

    /** حذف یک نوشته. */
    public function deletePost(int $id): void;

    /** به‌روزرسانی عنوان نوشته (slug نیز به‌روز می‌شود). */
    public function updatePostTitle(int $id, string $title): BlogEntity;
}
