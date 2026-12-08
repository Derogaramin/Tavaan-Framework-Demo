<?php

declare(strict_types=1);

namespace Tavaan\Engines\Validator;

use Tavaan\Engines\ErrorBag\ErrorBagEngine;
use Tavaan\Exception\ValidationRule\RuleExecution;

/**
 * مجموعهٔ قواعد اعتبارسنجی — trait (موتور ۱۱۷).
 *
 * قواعد ساخته‌شدهٔ فیلد: required/min/max/email/int/numeric/in/persianMobile/
 * string/array/boolean/url/uuid/date/confirmed/regex/between/size. هر قاعده یک
 * متد خصوصی (قابلیت‌آزمایی). dispatch با match توزیع می‌کند + extensions سفارشی.
 */
trait ValidationRules
{
    private const int MAX_REGEX_LENGTH = 200;

    /** آیا نام قاعدهٔ ساخته‌شده است؟ (قواعد سفارشی نکتهٔ جداگانه). */
    private function isKnownRule(string $name): bool
    {
        return in_array($name, [
            'required', 'min', 'max', 'email', 'int', 'numeric', 'in', 'persianMobile',
            'string', 'array', 'boolean', 'url', 'uuid', 'date', 'confirmed', 'regex',
            'between', 'size',
        ], true);
    }

    /** @param array<string, mixed> $data */
    private function dispatch(string $name, string $field, mixed $value, ?string $param, array $data, ErrorBagEngine $bag): void
    {
        if (isset($this->extensions[$name])) {
            ($this->extensions[$name])($field, $value, $param, $data, $bag);
            return;
        }
        match ($name) {
            'required' => $this->validateRequired($field, $value, $bag),
            'min' => $this->validateMin($field, $value, $param, $bag),
            'max' => $this->validateMax($field, $value, $param, $bag),
            'email' => $this->validateEmail($field, $value, $bag),
            'int' => $this->validateInt($field, $value, $bag),
            'numeric' => $this->validateNumeric($field, $value, $bag),
            'in' => $this->validateIn($field, $value, $param, $bag),
            'persianMobile' => $this->validatePersianMobile($field, $value, $bag),
            'string' => $this->validateString($field, $value, $bag),
            'array' => $this->validateArray($field, $value, $bag),
            'boolean' => $this->validateBoolean($field, $value, $bag),
            'url' => $this->validateUrl($field, $value, $bag),
            'uuid' => $this->validateUuid($field, $value, $bag),
            'date' => $this->validateDate($field, $value, $bag),
            'confirmed' => $this->validateConfirmed($field, $value, $data, $bag),
            'regex' => $this->validateRegex($field, $value, $param, $bag),
            'between' => $this->validateBetween($field, $value, $param, $bag),
            'size' => $this->validateSize($field, $value, $param, $bag),
            default => RuleExecution::raise('قاعدهٔ ناشناخته — unknown rule: ' . $name, ['rule' => $name]),
        };
    }

    private function validateRequired(string $field, mixed $value, ErrorBagEngine $bag): void
    {
        if ($value === null || $value === '') {
            $bag->add($field, 'فیلد الزامی است — ' . $field . ' is required');
        }
    }

    private function validateMin(string $field, mixed $value, ?string $param, ErrorBagEngine $bag): void
    {
        if (mb_strlen((string) $value) < (int) $param) {
            $bag->add($field, 'حداقل ' . $param . ' نویسه — min length ' . $param);
        }
    }

    private function validateMax(string $field, mixed $value, ?string $param, ErrorBagEngine $bag): void
    {
        if (mb_strlen((string) $value) > (int) $param) {
            $bag->add($field, 'حداکثر ' . $param . ' نویسه — max length ' . $param);
        }
    }

    private function validateEmail(string $field, mixed $value, ErrorBagEngine $bag): void
    {
        if (filter_var((string) $value, \FILTER_VALIDATE_EMAIL) === false) {
            $bag->add($field, 'ایمیل نامعتبر — invalid email');
        }
    }

    private function validateInt(string $field, mixed $value, ErrorBagEngine $bag): void
    {
        if (preg_match('/^-?\d+$/', (string) $value) !== 1) {
            $bag->add($field, 'عدد صحیح نیست — not an integer');
        }
    }

    private function validateNumeric(string $field, mixed $value, ErrorBagEngine $bag): void
    {
        if (!is_numeric($value)) {
            $bag->add($field, 'عدد نیست — not numeric');
        }
    }

    /** in با جداکننده ، (نه |). */
    private function validateIn(string $field, mixed $value, ?string $param, ErrorBagEngine $bag): void
    {
        $allowed = explode(',', (string) $param);
        if (!in_array((string) $value, $allowed, true)) {
            $bag->add($field, 'مقدار مجاز نیست — value not in allowed set');
        }
    }

    private function validatePersianMobile(string $field, mixed $value, ErrorBagEngine $bag): void
    {
        if (preg_match('/^09\d{9}$/', (string) $value) !== 1) {
            $bag->add($field, 'موبایل ایرانی نامعتبر — invalid Iranian mobile');
        }
    }

    private function validateString(string $field, mixed $value, ErrorBagEngine $bag): void
    {
        if (!is_string($value)) {
            $bag->add($field, 'رشته نیست — not a string');
        }
    }

    private function validateArray(string $field, mixed $value, ErrorBagEngine $bag): void
    {
        if (!is_array($value)) {
            $bag->add($field, 'آرایه نیست — not an array');
        }
    }

    private function validateBoolean(string $field, mixed $value, ErrorBagEngine $bag): void
    {
        $ok = is_bool($value) || in_array((string) $value, ['1', '0', 'true', 'false'], true);
        if (!$ok) {
            $bag->add($field, 'بولی نیست — not a boolean');
        }
    }

    private function validateUrl(string $field, mixed $value, ErrorBagEngine $bag): void
    {
        if (filter_var((string) $value, \FILTER_VALIDATE_URL) === false) {
            $bag->add($field, 'URL نامعتبر — invalid url');
        }
    }

    private function validateUuid(string $field, mixed $value, ErrorBagEngine $bag): void
    {
        if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', (string) $value) !== 1) {
            $bag->add($field, 'UUID نامعتبر — invalid uuid');
        }
    }

    private function validateDate(string $field, mixed $value, ErrorBagEngine $bag): void
    {
        if (strtotime((string) $value) === false) {
            $bag->add($field, 'تاریخ نامعتبر — invalid date');
        }
    }

    /** @param array<string, mixed> $data */
    private function validateConfirmed(string $field, mixed $value, array $data, ErrorBagEngine $bag): void
    {
        $confirmation = $data[$field . '_confirmation'] ?? null;
        if ($confirmation !== $value) {
            $bag->add($field, 'تأیید نمی‌شود — confirmation mismatch');
        }
    }

    /** regex با auto-anchor + cap طول (ضد ReDoS). */
    private function validateRegex(string $field, mixed $value, ?string $param, ErrorBagEngine $bag): void
    {
        $pattern = (string) $param;
        if (strlen($pattern) > self::MAX_REGEX_LENGTH) {
            RuleExecution::raise('الگوی regex بیش از حد بلند — regex pattern too long', ['rule' => 'regex', 'length' => strlen($pattern)]);
        }
        if (!str_starts_with($pattern, '^')) {
            $pattern = '^' . $pattern;
        }
        if (!str_ends_with($pattern, '$')) {
            $pattern .= '$';
        }
        $delim = '#';
        $full = $delim . str_replace($delim, '\\' . $delim, $pattern) . $delim;
        if (preg_match($full, (string) $value) !== 1) {
            $bag->add($field, 'با الگو مطابقت ندارد — regex mismatch');
        }
    }

    private function validateBetween(string $field, mixed $value, ?string $param, ErrorBagEngine $bag): void
    {
        [$min, $max] = array_pad(explode(',', (string) $param, 2), 2, null);
        if (is_numeric($value)) {
            $v = (float) $value;
            $ok = $v >= (float) $min && $v <= (float) $max;
        } else {
            $len = mb_strlen((string) $value);
            $ok = $len >= (int) $min && $len <= (int) $max;
        }
        if (!$ok) {
            $bag->add($field, 'خارج بازه — not between ' . $min . ' and ' . $max);
        }
    }

    private function validateSize(string $field, mixed $value, ?string $param, ErrorBagEngine $bag): void
    {
        $expected = (int) $param;
        if (is_numeric($value)) {
            $ok = (float) $value === (float) $expected;
        } else {
            $ok = mb_strlen((string) $value) === $expected;
        }
        if (!$ok) {
            $bag->add($field, 'اندازه نادرست — size must be ' . $expected);
        }
    }
}
