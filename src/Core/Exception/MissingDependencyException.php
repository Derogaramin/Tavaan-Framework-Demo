<?php

declare(strict_types=1);

namespace Tavaan\Core\Exception;

use Tavaan\Exception\TavaanException;

/**
 * وابستگی‌های غایب یک جزء مستقل (init.php مرحلهٔ ۴).
 *
 * وقتی init.php یک جزء در حالت مستقل اجرا می‌شود و وابستگی‌های مانیفست
 * (depends_on، uses_*، includes_*) حاضر نیستند، این استثنا با لیست کامل
 * وابستگی‌های غایب پرتاب می‌شود.
 * مرجع: ساختار جدید.md، بخش ۱۰.۱۰.۴.
 */
class MissingDependencyException extends TavaanException
{
    protected const CODE = 9101;

    public const MESSAGE_ID = 'ERR_MISSING_DEP';

    protected const DEFAULT_MESSAGE = 'وابستگی غایب — missing dependency';

    /** @var list<string> شناسهٔ وابستگی‌های غایب */
    public readonly array $missing;

    /**
     * @param string        $unitId  شناسهٔ جزء (مثل engine.errorhandler)
     * @param list<string>  $missing لیست شناسهٔ وابستگی‌های غایب
     */
    public function __construct(string $unitId, array $missing)
    {
        $this->missing = array_values($missing);
        parent::__construct(
            \sprintf('%s: missing dependencies → %s', $unitId, \implode(', ', $this->missing)),
            ['unit_id' => $unitId, 'missing' => $this->missing],
        );
    }
}
