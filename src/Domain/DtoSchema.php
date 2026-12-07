<?php

declare(strict_types=1);

namespace Tavaan\Domain;

use Tavaan\Engines\Database\Exceptions\DatabaseEngineException;
use Tavaan\Engines\Database\Quoter;

/**
 * شمای DTO — مقدار-شیء تغییرناپذیر برای سیاست fillable + hidden (گروه ۵b، DOC-FOLLOWUP-013).
 *
 * مالک سیاست mass-assignment (fillable) و نشت payload (hidden) برای DtoEngine:
 *  - fillable: کلیدهای مجاز در ساخت (خارج از fillable → Hydration، رد mass-assignment).
 *  - hidden: کلیدهای excluded از toArray/jsonSerialize (مانند password/token)؛
 *    __get همچنان به آن‌ها دسترسی می‌دهد (کد مورد اعتماد می‌تواند بخواند).
 *
 * هر شناسه در زمان ساخت از Quoter::isValid عبور می‌کند (انحراف → DatabaseEngineException
 * با nameHash) — الگوی EntityMetadata. mirrors guardFillable.
 */
final readonly class DtoSchema
{
    /**
     * @param list<string> $fillable
     * @param list<string> $hidden
     */
    public function __construct(
        public array $fillable,
        public array $hidden = [],
    ) {
        foreach ($this->fillable as $column) {
            $this->assertIdentifier($column, 'fillable');
        }
        foreach ($this->hidden as $column) {
            $this->assertIdentifier($column, 'hidden');
        }
    }

    private function assertIdentifier(string $name, string $field): void
    {
        if (!Quoter::isValid($name)) {
            DatabaseEngineException::raise(
                'شناسهٔ شمای DTO نامعتبر — invalid dto schema identifier',
                ['field' => $field, 'nameHash' => hash('sha256', $name)],
            );
        }
    }
}
