<?php

declare(strict_types=1);

namespace Tavaan\Core\Kernel;

use Tavaan\Core\Exception\ContractMismatchException;

/**
 * تطبیق‌دهندهٔ نسخهٔ قرارداد با contracts.lock.json.
 *
 * در بوت، نسخهٔ اعلامی هر جزء (contract_version در مانیفست) با نسخهٔ قفل‌شده
 * در contracts.lock.json تطبیق داده می‌شود؛ ناسازگاری → ContractMismatchException.
 * مرجع: ساختار جدید.md، بخش ۶.۱ (ContractResolver).
 */
final class ContractResolver
{
    /** @var array<string, string> */
    private readonly array $lock;

    public function __construct(string $lockPath)
    {
        $json = json_decode((string) file_get_contents($lockPath), true);
        $this->lock = is_array($json) ? (array) ($json['contracts'] ?? []) : [];
    }

    public function lockedVersion(string $contractFqcn): ?string
    {
        return $this->lock[$contractFqcn] ?? null;
    }

    /** @return array<string, string> */
    public function all(): array
    {
        return $this->lock;
    }

    /**
     * تطبیق نسخهٔ اعلامی با قفل.
     *
     * @param string $declared مانند "^2.0" یا "2.0.0"
     * @throws ContractMismatchException وقتی نسخهٔ اعلامی با قفل سازگار نباشد
     */
    public function assert(string $contractFqcn, string $declared): void
    {
        $locked = $this->lockedVersion($contractFqcn);
        if ($locked === null) {
            return; // قرارداد در قفل نیست → اعمال نشده، عبور
        }
        if (!$this->satisfies($declared, $locked)) {
            throw new ContractMismatchException($contractFqcn, $locked, $declared);
        }
    }

    private function satisfies(string $declared, string $locked): bool
    {
        if ($declared === $locked) {
            return true;
        }
        if (str_starts_with($declared, '^')) {
            $major = (int) substr($declared, 1);
            $next = $major + 1;

            return version_compare($locked, "{$major}.0.0", '>=') && version_compare($locked, "{$next}.0.0", '<');
        }

        return version_compare($locked, $declared, '==');
    }
}
