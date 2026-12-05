<?php

declare(strict_types=1);

namespace Tavaan\Core\Exception;

use Tavaan\Exception\TavaanException;

/**
 * ناسازگاری نسخهٔ قرارداد پایه با contracts.lock.json.
 *
 * ContractResolver نسخهٔ اعلامی هر جزء را با نسخهٔ قفل‌شده تطبیق می‌دهد؛
 * ناسازگاری → این استثنا.
 * مرجع: ساختار جدید.md، بخش ۶.۱.
 */
class ContractMismatchException extends TavaanException
{
    protected const CODE = 9102;

    public const MESSAGE_ID = 'ERR_CONTRACT_MISMATCH';

    protected const DEFAULT_MESSAGE = 'ناسازگاری نسخهٔ قرارداد — contract version mismatch';

    public function __construct(string $contract, string $expected, string $actual)
    {
        parent::__construct(
            \sprintf('%s: انتظار %s، واقعیت %s — expected %s, got %s', $contract, $expected, $actual, $expected, $actual),
            ['contract' => $contract, 'expected' => $expected, 'actual' => $actual],
        );
    }
}
