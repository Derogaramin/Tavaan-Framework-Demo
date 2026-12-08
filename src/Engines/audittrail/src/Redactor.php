<?php

declare(strict_types=1);

namespace Tavaan\Engines\AuditTrail;

/**
 * ویراستار رکورد ممیزی — شیء مقدار تغییرناپذیر (موتور ۳۶).
 *
 * کلیدهای بار حساس (password، secret، token، authorization، cookie و بسط
 * گروه ۹: api_key، session، iban، card، cvv، pin، access_token، refresh_token،
 * bearer، private_key) را در رکورد ممیزی پنهان می‌کند تا نشت اعتبارنامه‌ها از
 * زنجیرهٔ ممیزی بسته شود. بازگشت بازگشتی روی آرایه‌های تودرتو؛ مقدارِ کلیدِ
 * منطبق → '[REDACTED]'.
 *
 * تطبیق مرز-واژه‌ای (group ۹ L-3): کلید به‌فرم کوچک split روی غیرالفبایی می‌شود
 * و هر قطعه با ترم‌های denylist برابری می‌کند؛ تطبیق دقیق نیز پذیرفته است. این
 * از تطبیقِ زیررشته‌ایِ خام پرهیز می‌کند تا `pin` در `spine` یا `card` در
 * `discard` پرچم نخورد و در عین حال `user_session`/`card_number` پنهان شوند.
 */
final readonly class Redactor
{
    /**
     * @var list<string> فهرست کلیدهای حساس (lowercase) — بسط گروه ۹.
     */
    public const DEFAULT_DENYLIST = [
        'password',
        'secret',
        'token',
        'authorization',
        'cookie',
        'api_key',
        'session',
        'iban',
        'card',
        'cvv',
        'pin',
        'access_token',
        'refresh_token',
        'bearer',
        'private_key',
    ];

    /**
     * @param list<string> $denylist فهرست کلیدهای حساس (case-insensitive)
     */
    public function __construct(
        public array $denylist = self::DEFAULT_DENYLIST,
    ) {}

    /**
     * پنهان‌کردن کلیدهای حساس در بار (بازگشتی روی آرایه‌های تودرتو).
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function redact(array $payload): array
    {
        $out = [];
        foreach ($payload as $key => $value) {
            if ($this->isSensitive((string) $key)) {
                $out[$key] = '[REDACTED]';
                continue;
            }
            $out[$key] = is_array($value) ? $this->redact($value) : $value;
        }

        return $out;
    }

    /**
     * آیا کلید حساس است؟ (case-insensitive، تطبیق دقیق یا مرز-واژه‌ای).
     *
     * قطعه‌بندی روی `[^a-z0-9]+` پس از lowercase — `user_session` →
     * `['user','session']`، `card_number` → `['card','number']`. تطبیق دقیق نیز
     * پذیرفته است (`password`، `iban`). زیررشتهٔ خام ممنوع (رد `pin` در `spine`).
     */
    private function isSensitive(string $key): bool
    {
        $lower = strtolower($key);
        foreach ($this->denylist as $term) {
            $term = strtolower($term);
            if ($lower === $term) {
                return true;
            }
            foreach (preg_split('/[^a-z0-9]+/', $lower) ?: [] as $segment) {
                if ($segment === $term) {
                    return true;
                }
            }
        }

        return false;
    }
}
