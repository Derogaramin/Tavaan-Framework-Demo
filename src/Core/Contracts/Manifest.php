<?php

declare(strict_types=1);

namespace Tavaan\Core\Contracts;

/**
 * مانیفست هر جزء — شیء مقدار (Value Object) تغییرناپذیر.
 *
 * مرجع ساختار: tavaan/02-موتورها/01-هسته/001-errorhandler/17-machine-readable.md
 * فیلدهای الزامی شمای مانیفست: id، name، contract، profile، survival.
 */
final readonly class Manifest
{
    /**
     * @param list<string> $profile    پروفایل‌های مجاز اجرا (shared و/یا full)
     * @param list<string> $dependsOn  شناسه‌های وابستگی (به‌ترتیب اعلام)
     */
    public function __construct(
        public string $id,
        public string $version,
        public string $name = '',
        public string $persianName = '',
        public string $contract = 'EngineContract',
        public int $layer = 0,
        public int $phase = 0,
        public string $group = 'kernel',
        public array $profile = ['shared', 'full'],
        public string $survival = 'vital',
        public array $dependsOn = [],
        public bool $swappable = false,
        public int $minImplementations = 1,
    ) {}

    /**
     * ساخت مانیفست از آرایهٔ ماشین‌خوان (خروجی JSON مانیفست).
     *
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (string) ($data['id'] ?? ''),
            version: (string) ($data['version'] ?? '0.0.0'),
            name: (string) ($data['name'] ?? ''),
            persianName: (string) ($data['persian_name'] ?? ''),
            contract: (string) ($data['contract'] ?? 'EngineContract'),
            layer: (int) ($data['layer'] ?? 0),
            phase: (int) ($data['phase'] ?? 0),
            group: (string) ($data['group'] ?? 'kernel'),
            profile: array_values((array) ($data['profile'] ?? ['shared', 'full'])),
            survival: (string) ($data['survival'] ?? 'vital'),
            dependsOn: array_values((array) ($data['depends_on'] ?? [])),
            swappable: (bool) ($data['swappable'] ?? false),
            minImplementations: (int) ($data['min_implementations'] ?? 1),
        );
    }

    /**
     * تبدیل به آرایهٔ ماشین‌خوان (هم‌نام فیلدهای سند).
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'version' => $this->version,
            'name' => $this->name,
            'persian_name' => $this->persianName,
            'contract' => $this->contract,
            'layer' => $this->layer,
            'phase' => $this->phase,
            'group' => $this->group,
            'profile' => $this->profile,
            'survival' => $this->survival,
            'depends_on' => $this->dependsOn,
            'swappable' => $this->swappable,
            'min_implementations' => $this->minImplementations,
        ];
    }
}
