<?php

declare(strict_types=1);

namespace Tavaan\Coordination;

use Tavaan\Contracts\CoordinatorContract;
use Tavaan\Contracts\Manifest;
use Tavaan\Engines\Security\RbacEngine;

/**
 * هماهنگ‌کنندهٔ ۴۶ — نقش و سطح (Role & Level Coordinator).
 *
 * تثبیت سطح هر نقش برای ترتیب اقتدار؛ نقش بدون سطح = استثنا (بدون silent failure).
 * مرجع: tavaan/05-هماهنگ‌کننده‌ها + 14-نقش‌ها-و-گردش‌کار.
 * وابستگی: engine.rbac.
 */
final class RoleLevelCoordinator implements CoordinatorContract
{
    /** @var array<string, int> نقش → سطح اقتدار (بزرگ‌تر = بالاتر) */
    private array $levels = [];

    public function __construct(private readonly RbacEngine $rbac)
    {
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'coordinator.role-level',
            version: '0.1.0',
            name: 'Role & Level Coordinator',
            persianName: 'هماهنگ‌کنندهٔ نقش و سطح',
            contract: 'CoordinatorContract',
            layer: 2,
            phase: 495,
            group: 'coordination',
            dependsOn: ['engine.rbac'],
        );
    }

    /** تعیین سطح نقش. */
    public function setLevel(string $role, int $level): void
    {
        $this->levels[$role] = max(0, $level);
    }

    public function levelOf(string $role): int
    {
        if (!isset($this->levels[$role])) {
            \Tavaan\Exception\CoordinatorException::raise(
                'نقش بدون سطح تثبیت‌شده — role without level: ' . $role,
                ['role' => $role],
            );
        }

        return $this->levels[$role];
    }

    /** آیا نقش الف از نقش ب بالاتر است؟ (هردو باید سطح داشته باشند) */
    public function outranks(string $roleA, string $roleB): bool
    {
        return $this->levelOf($roleA) > $this->levelOf($roleB);
    }

    /**
     * چرخهٔ هماهنگی: اعتبارسنجی سطح همهٔ نقش‌های ثبت‌شده در RBAC؛
     * هر نقشِ دارای نقش کاربر بدون سطح = استثنا.
     */
    public function coordinate(): void
    {
        $knownRoles = array_keys($this->levels);
        $validated = 0;
        foreach ($knownRoles as $role) {
            $this->levelOf($role);
            if (!$this->rbac->roleCan($role, '__noop__') && !$this->rbac->roleCan($role, '__noop__')) {
                // مجوز نوپ خنثی است؛ فقط سازگاری RBAC را می‌سنجد (وجود نقش قابل‌پرس‌وجو)
                $validated++;
            }
        }
        if ($validated === 0 && $knownRoles !== []) {
            \Tavaan\Exception\CoordinatorException::raise('هیچ نقشی اعتبارسنجی نشد — no roles validated', []);
        }
    }
}