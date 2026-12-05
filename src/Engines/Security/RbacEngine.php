<?php

declare(strict_types=1);

namespace Tavaan\Engines\Security;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۲۵ — RBAC: نقش و مجوز (phase 340، security).
 *
 * نقش‌ها با ارث‌بری و مجوزها؛ اجازهٔ نداشتن = استثنای PermissionDenied.
 * وابستگی: engine.auth.
 */
final class RbacEngine extends AbstractEngine
{
    /** @var array<string, list<string>> نقش → مجوزهای مستقیم */
    private array $permissions = [];

    /** @var array<string, list<string>> نقش → والد‌ها (ارث) */
    private array $parents = [];

    /** @var array<string, list<string>> کاربر → نقش‌ها */
    private array $userRoles = [];

    public function defineRole(string $role, array $permissions = [], array $inherits = []): void
    {
        $this->permissions[$role] = array_values($permissions);
        $this->parents[$role] = array_values($inherits);
    }

    public function assign(string $user, string $role): void
    {
        $this->userRoles[$user][] = $role;
    }

    /** @return list<string> نقش‌های کاربر */
    public function rolesOf(string $user): array
    {
        return array_values(array_unique($this->userRoles[$user] ?? []));
    }

    /** آیا نقش مجوز دارد؟ (با ارث‌بری یک‌سطح‌به‌بالا) */
    public function roleCan(string $role, string $permission): bool
    {
        $direct = in_array($permission, $this->permissions[$role] ?? [], true);
        if ($direct) {
            return true;
        }
        foreach ($this->parents[$role] ?? [] as $parent) {
            if (in_array($permission, $this->permissions[$parent] ?? [], true)) {
                return true;
            }
        }

        return false;
    }

    public function can(string $user, string $permission): bool
    {
        foreach ($this->rolesOf($user) as $role) {
            if ($this->roleCan($role, $permission)) {
                return true;
            }
        }

        return false;
    }

    /** اجبار؛ عدم مجوز = استثنای PermissionDenied. */
    public function authorize(string $user, string $permission): void
    {
        if (!$this->can($user, $permission)) {
            \Tavaan\Exception\Access\PermissionDenied::raise(
                'دسترسی مجاز نیست — permission denied: ' . $permission . ' برای ' . $user,
                ['user' => $user, 'permission' => $permission],
            );
        }
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.rbac', version: '0.1.0', name: 'RBAC', persianName: 'کنترل دسترسی نقش‌محور', layer: 2, phase: 340, group: 'security', dependsOn: ['engine.auth']);
    }
}
