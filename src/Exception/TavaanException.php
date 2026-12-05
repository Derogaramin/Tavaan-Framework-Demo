<?php

declare(strict_types=1);

namespace Tavaan\Exception;

/**
 * ریشهٔ سلسله‌مراتب استثناهای فریمورک Tavaan (توان).
 *
 * قواعد (بخش ۰۹-استثناها / 01-تاکسونومی):
 * ۱. هر استثنا از TavaanException ارث می‌برد.
 * ۲. هر استثنا docblock کامل، پیام پیش‌فرض دوزبانه و کد یکتا دارد.
 * ۳. هیچ silent failure مجاز نیست.
 * ۴. استثنای عمومی PHP ممنوع است؛ همیشه TavaanException پرتاب می‌شود.
 *
 * شناسه سند مرجع: DOC-EXC-TAXONOMY (tavaan/09-استثناها/01-تاکسونومی.md)
 */
abstract class TavaanException extends \RuntimeException
{
    /** کد عددی یکتای دسته (هر دسته بازهٔ اختصاصی دارد). */
    protected const CODE = 0;

    /** شناسهٔ پیام (MessageId) یکتا برای بومی‌سازی. */
    public const MESSAGE_ID = 'ERR_TAVAAN';

    /** پیام پیش‌فرض دوزبانه (فارسی — English). */
    protected const DEFAULT_MESSAGE = 'خطای فریمورک توان — Tavaan framework error';

    /** @var array<string, mixed> زمینهٔ خطا برای پایش و بازیابی */
    private array $context;

    private string $messageId;

    /**
     * @param array<string, mixed> $context
     */
    public function __construct(string $message = '', array $context = [], ?\Throwable $previous = null)
    {
        $this->messageId = static::MESSAGE_ID;
        $this->context = $context;
        parent::__construct(
            $message === '' ? static::DEFAULT_MESSAGE : $message,
            static::code(),
            $previous,
        );
    }

    /** کد عددی یکتای این دسته استثنا. */
    final public static function code(): int
    {
        return static::CODE;
    }

    /** شناسهٔ پیام برای ترجمه و بومی‌سازی. */
    final public function messageId(): string
    {
        return $this->messageId;
    }

    /** @return array<string, mixed> */
    final public function context(): array
    {
        return $this->context;
    }

    /** پیام پیش‌فرض دوزبانهٔ این دسته. */
    final public static function defaultMessage(): string
    {
        return static::DEFAULT_MESSAGE;
    }

    /**
     * کارخانهٔ پرتاب استثنا؛ جایگزین استثنای عمومی PHP.
     *
     * @param array<string, mixed> $context
     */
    public static function raise(string $message = '', array $context = [], ?\Throwable $previous = null): never
    {
        throw new static($message, $context, $previous);
    }
}
