<?php

declare(strict_types=1);

namespace Tavaan\Engines\Auth;

/**
 * سیاست قفل‌حساب — شیء مقدار تغییرناپذیر (cross-group A، موتور ۲۴).
 *
 * پارامترهای کنترل قفل‌حساب: حداکثر تلاش، پنجرهٔ شمارش، مدت قفل، و هش
 * ساختگی برای برابرسازی زمانِ تأیید (timing equalization) هنگام ورود
 * کاربر ناموجود — می‌بندد oracle Enumeration نام کاربری را.
 *
 * dummyHash یک هش Argon2id از یک مقدار تصادفی است با همان پارامترهای
 * PasswordEngine (m=۶۵۵۳۶، t=۴، p=۱)؛ password_verify روی آن همان هزینهٔ
 * محاسباتیِ کاربر واقعی را دارد → دیوار-ساعتِ ورود ناموفقِ کاربر ناموجود
 * ≈ کاربر واقعی (±۱۰٪) و نشت وجود-نام‌کاربری از طریق زمان‌سنجی بسته می‌شود.
 */
final readonly class LockoutPolicy
{
    /**
     * هش ساختگی Argon2id (پیش‌محاسبه‌شده با پارامترهای OWASP یکسان با
     * PasswordEngine). متن‌خام هرگز بازگشت نمی‌خورد — فقط برای اجرای کاملِ
     * password_verify (هزینهٔ مساوی) به‌کار می‌آید.
     */
    public const DEFAULT_DUMMY_HASH = '$argon2id$v=19$m=65536,t=4,p=1$RXBDmOpNDe1Mf8drAPcWyQ$bCWs83KEzUUx3ixvoTu2vONZJxkyS/2Ad02RTdGNQ08';

    /**
     * @param int $maxAttempts     حداکثر تلاش ناموفق پیش از قفل (پیش‌فرض ۵)
     * @param int $windowSeconds   پنجرهٔ شمارش تلاش‌ها بر ثانیه (پیش‌فرض ۳۰۰)
     * @param int $lockoutSeconds  مدت قفل بر ثانیه پس از عبور از سقف (پیش‌فرض ۹۰۰)
     * @param string $dummyHash    هش Argon2id ساختگی برای برابرسازی زمان
     */
    public function __construct(
        public int $maxAttempts = 5,
        public int $windowSeconds = 300,
        public int $lockoutSeconds = 900,
        public string $dummyHash = self::DEFAULT_DUMMY_HASH,
    ) {
        if ($this->maxAttempts < 1) {
            \Tavaan\Exception\Configuration\ConfigInvalid::raise(
                'حداکثر تلاش قفل‌حساب باید ≥۱ باشد — maxAttempts must be ≥1',
                ['maxAttempts' => $this->maxAttempts],
            );
        }
        if ($this->dummyHash === '') {
            \Tavaan\Exception\Configuration\ConfigInvalid::raise(
                'هش ساختگی قفل‌حساب خالی است — dummyHash must not be empty',
                [],
            );
        }
    }
}
