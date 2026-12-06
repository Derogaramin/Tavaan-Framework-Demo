<?php

declare(strict_types=1);

namespace Tavaan\Orm;

use Tavaan\Engines\Database\Exceptions\DatabaseEngineException;
use Tavaan\Engines\Database\Quoter;

/**
 * مشخصات رابطهٔ موجودیت — شیء مقدار تغییرناپذیر (VO).
 *
 * نوع رابطه و شناسه‌ها در زمان ساخت اعتبارسنجی می‌شوند: type از allowlist
 * {hasMany, hasOne, belongsTo, manyToMany}، onDelete از {cascade, restrict, set_null}،
 * و childTable/foreignKey از Quoter::isValid (انحراف → DatabaseEngineException با nameHash).
 * به EntityMetadata وصل می‌شود تا GenericRepository::with($relation) کار کند.
 */
final readonly class RelationshipSpec
{
    private const TYPES = ['hasMany', 'hasOne', 'belongsTo', 'manyToMany'];
    private const ON_DELETE = ['cascade', 'restrict', 'set_null'];

    public function __construct(
        public string $type,
        public string $childTable,
        public string $foreignKey,
        public string $onDelete = 'restrict',
    ) {
        if (!in_array($this->type, self::TYPES, true)) {
            DatabaseEngineException::raise(
                'نوع رابطه نامعتبر — invalid relationship type',
                ['typeHash' => hash('sha256', $this->type)],
            );
        }
        if (!in_array($this->onDelete, self::ON_DELETE, true)) {
            DatabaseEngineException::raise(
                'on-delete نامعتبر — invalid onDelete',
                ['onDeleteHash' => hash('sha256', $this->onDelete)],
            );
        }
        $this->assertIdentifier($this->childTable, 'childTable');
        $this->assertIdentifier($this->foreignKey, 'foreignKey');
    }

    private function assertIdentifier(string $name, string $field): void
    {
        if (!Quoter::isValid($name)) {
            DatabaseEngineException::raise(
                'شناسهٔ رابطه نامعتبر — invalid relationship identifier',
                ['field' => $field, 'nameHash' => hash('sha256', $name)],
            );
        }
    }
}
