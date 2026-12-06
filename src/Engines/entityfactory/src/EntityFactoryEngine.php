<?php

declare(strict_types=1);

namespace Tavaan\Engines\EntityFactory;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Hydrator\HydratorEngine;
use Tavaan\Orm\EntityMetadata;

/**
 * موتور ۱۱۶ — Entity Factory: کارخانهٔ موجودیت (phase 380، orm).
 *
 * بازنویسی: create(EntityMetadata, overrides, defaults) — دادهٔ ادغام‌شده از guardFillable
 * عبور می‌کند (رد mass-assignment با Hydration) و انتساب به HydratorEngine::hydrate() واگذار
 * می‌شود (DRY — نقطهٔ یکتای اعتبارسنجی نوع/readonly). موجودیت‌های با آرگومان‌های اجباری
 * سازنده از طریق newInstanceWithoutConstructor (درون Hydrator) نمونه‌سازی می‌شوند؛
 * کلید fillable بدون پراپرتی → Hydration صریح (نه Error خام).
 *
 * dependsOn: [engine.hydrator] (was [engine.orm-core] — استفاده‌نشده بود؛ اکنون واقعی).
 */
final class EntityFactoryEngine extends AbstractEngine
{
    public function __construct(private readonly HydratorEngine $hydrator)
    {
    }

    /** @param array<string, mixed> $overrides @param array<string, mixed> $defaults */
    public function create(EntityMetadata $meta, array $overrides = [], array $defaults = []): object
    {
        $data = $meta->guardFillable([...$defaults, ...$overrides]);

        return $this->hydrator->hydrate($data, $meta);
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.entity-factory', version: '0.1.0', name: 'Entity Factory', persianName: 'کارخانهٔ موجودیت', layer: 1, phase: 380, group: 'orm', dependsOn: ['engine.hydrator']);
    }
}
