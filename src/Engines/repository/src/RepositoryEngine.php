<?php

declare(strict_types=1);

namespace Tavaan\Engines\Repository;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\OrmCore\OrmCoreEngine;
use Tavaan\Orm\EntityMetadata;

/**
 * موتور ۱۸ — Repository: مخزن عمومی CRUD (phase 240، persistence).
 *
 * پاس‌دهندهٔ خالص به OrmCoreEngine::repository(EntityMetadata) → GenericRepository.
 * وابستگی: فقط engine.orm-core (engine.query-builder پیش‌تر حذف شد — استفاده‌نشده).
 *
 * DOC-FOLLOWUP-012 resolved: شکاف‌های mass-assignment و SQLi در OrmCore (گروه ۵)
 * به‌صورت گذارا از طریق بازنویسی کامل OrmCoreEngine + EntityMetadata fillable +
 * GenericRepository بسته شد. Repository خود پاس‌دهنده‌ای بدون منطق است؛ امضای
 * for() به EntityMetadata تغییر کرد تا قرارداد نوع‌دار حفظ شود (تغییر اجباری برای
 * هم‌گذاری با امضای جدید OrmCore::repository — بدون افزودن منطق).
 */
final class RepositoryEngine extends AbstractEngine
{
    public function __construct(private readonly OrmCoreEngine $orm)
    {
    }

    public function for(EntityMetadata $meta): RepositoryContract
    {
        return $this->orm->repository($meta);
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.repository',
            version: '0.1.0',
            name: 'Repository',
            persianName: 'مخزن',
            layer: 2,
            phase: 240,
            group: 'persistence',
            dependsOn: ['engine.orm-core'],
        );
    }
}
