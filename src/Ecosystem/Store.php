<?php

declare(strict_types=1);

namespace Tavaan\Ecosystem;

use Tavaan\Exception\InfrastructureException;

/**
 * Tavaan-Store: ثبتگاه ماژول‌های اکوسیستم.
 *
 * ماژول‌ها (Blog، Shop و ...) با شناسهٔ یکتا ثبت و بازیابی می‌شوند.
 * بدون وابستگی خارجی؛ نقشهٔ ماژول‌ها در حافظه نگه‌داری می‌شود.
 */
final class Store
{
    /** @var array<string, Module> */
    private array $modules = [];

    public function register(Module $module): void
    {
        $this->modules[$module->id()] = $module;
    }

    public function has(string $id): bool
    {
        return isset($this->modules[$id]);
    }

    public function get(string $id): Module
    {
        if (!isset($this->modules[$id])) {
            InfrastructureException::raise('ماژول یافت نشد — module not found: ' . $id, ['module' => $id]);
        }

        return $this->modules[$id];
    }

    /** @return list<string> */
    public function ids(): array
    {
        return array_keys($this->modules);
    }

    public function count(): int
    {
        return count($this->modules);
    }

    /** همهٔ ماژول‌ها را بوت می‌کند. */
    public function bootAll(): void
    {
        foreach ($this->modules as $module) {
            $module->boot();
        }
    }
}
