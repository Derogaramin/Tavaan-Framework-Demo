<?php

declare(strict_types=1);

namespace Tavaan\Engines\Rbac;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۲۵ — RBAC: نقش و مجوز (phase 340، security).
 *
 * نقش‌ها با ارث‌بری بازگشتی (چندسطحی) + تشخیص چرخه (cycle guard با visited-set)
 * + deny-precedence (مجوز با پیشوند `!` = رد صریح، برتر از allow). کاربر رشته‌ای
 * decoupled است؛ caller `auth->user()` را می‌گذارد (نه وابستگی به Auth).
 *
 * وابستگی: هیچ (standalone — Auth از RBAC استفاده می‌کند، نه برعکس).
 */
final class RbacEngine extends AbstractEngine
{
    /** @var array<string, list<string>> نقش → مجوزهای مجاز مستقیم */
    private array $allows = [];

    /** @var array<string, list<string>> نقش → مجوزهای ردشده (deny-precedence) */
    private array $denies = [];

    /** @var array<string, list<string>> نقش → والد‌ها (ارث بازگشتی) */
    private array $parents = [];

    /** @var array<string, list<string>> کاربر → نقش‌ها */
    private array $userRoles = [];

    /**
     * تعریف نقش — فرم آرایه‌ای قدیمی یا RbacRole VO.
     *
     * در فرم آرایه‌ای، مجوز با پیشوند `!` به‌عنوان deny ثبت می‌شود (deny-wins).
     * @param string|RbacRole $role
     * @param list<string> $permissions مجوزها (با `!` برای deny)
     * @param list<string> $inherits    نقش‌های والد
     */
    public function defineRole(string|RbacRole $role, array $permissions = [], array $inherits = []): void
    {
        if ($role instanceof RbacRole) {
            $this->allows[$role->name] = array_values($role->allows);
            $this->denies[$role->name] = array_values($role->denies);
            $this->parents[$role->name] = array_values($role->inherits);

            return;
        }
        [$allows, $denies] = $this->splitPermissions($permissions);
        $this->allows[$role] = $allows;
        $this->denies[$role] = $denies;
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

    /**
     * آیا نقش مجوز دارد؟ ارث‌بری بازگشتی با تشخیص چرخه + deny-precedence.
     *
     * deny صریح در نقش → false فوری (deny-wins). سپس allow مستقیم → true.
     * سپس والد‌ها به‌صورت بازگشتی با visited-set (cycle guard).
     */
    public function roleCan(string $role, string $permission): bool
    {
        $visited = [];

        return $this->roleCanRecursive($role, $permission, $visited);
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
        return new Manifest(
            id: 'engine.rbac',
            version: '0.1.0',
            name: 'RBAC',
            persianName: 'کنترل دسترسی نقش‌محور',
            layer: 2,
            phase: 340,
            group: 'security',
            dependsOn: [],
        );
    }

    /** ارث‌بری بازگشتی با cycle guard + deny-precedence. */
    private function roleCanRecursive(string $role, string $permission, array &$visited): bool
    {
        if (isset($visited[$role])) {
            return false; // cycle guard — بازدیدشده را دوباره طی نمی‌کنیم
        }
        $visited[$role] = true;
        if (in_array($permission, $this->denies[$role] ?? [], true)) {
            return false; // deny-precedence: deny صریح برتر از allow
        }
        if (in_array($permission, $this->allows[$role] ?? [], true)) {
            return true;
        }
        foreach ($this->parents[$role] ?? [] as $parent) {
            if ($this->roleCanRecursive($parent, $permission, $visited)) {
                return true;
            }
        }

        return false;
    }

    /** @return array{list<string>, list<string>} [allows, denies] از فرم قدیمی. */
    private function splitPermissions(array $permissions): array
    {
        $allows = [];
        $denies = [];
        foreach ($permissions as $perm) {
            if (is_string($perm) && str_starts_with($perm, '!')) {
                $denies[] = substr($perm, 1);
            } elseif (is_string($perm)) {
                $allows[] = $perm;
            }
        }

        return [$allows, $denies];
    }
}
