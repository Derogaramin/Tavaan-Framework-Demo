<?php

declare(strict_types=1);

namespace Tavaan\Engines\Validator;
use Tavaan\Engines\ErrorBag\ErrorBagEngine;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۱۱۷ — Validator: اعتبارسنجی قاعده‌محور (phase 390، validation).
 *
 * قواعد: required، min:N، max:N، email، int، in:a|b، numeric، persianMobile.
 * خروجی ErrorBag نوع‌دار؛ شکست قاعده = خطا در کیسه (نه استثنا).
 * وابستگی: engine.error-bag.
 */
final class ValidatorEngine extends AbstractEngine
{
    /** @param array<string, mixed> $data @param array<string, list<string>> $rules */
    public function validate(array $data, array $rules): ErrorBagEngine
    {
        $bag = new ErrorBagEngine();
        foreach ($rules as $field => $fieldRules) {
            $value = $data[$field] ?? null;
            $present = $value !== null && $value !== '';
            foreach ($fieldRules as $rule) {
                [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);
                switch ($name) {
                    case 'required':
                        if (!$present) {
                            $bag->add($field, 'فیلد الزامی است — ' . $field . ' is required');
                        }
                        break;
                    case 'min':
                        if ($present && mb_strlen((string) $value) < (int) $param) {
                            $bag->add($field, 'حداقل ' . $param . ' نویسه — min length ' . $param);
                        }
                        break;
                    case 'max':
                        if ($present && mb_strlen((string) $value) > (int) $param) {
                            $bag->add($field, 'حداکثر ' . $param . ' نویسه — max length ' . $param);
                        }
                        break;
                    case 'email':
                        if ($present && filter_var((string) $value, \FILTER_VALIDATE_EMAIL) === false) {
                            $bag->add($field, 'ایمیل نامعتبر — invalid email');
                        }
                        break;
                    case 'int':
                        if ($present && preg_match('/^-?\d+$/', (string) $value) !== 1) {
                            $bag->add($field, 'عدد صحیح نیست — not an integer');
                        }
                        break;
                    case 'numeric':
                        if ($present && !is_numeric($value)) {
                            $bag->add($field, 'عدد نیست — not numeric');
                        }
                        break;
                    case 'in':
                        $allowed = explode('|', (string) $param);
                        if ($present && !in_array((string) $value, $allowed, true)) {
                            $bag->add($field, 'مقدار مجاز نیست — value not in allowed set');
                        }
                        break;
                    case 'persianMobile':
                        if ($present && preg_match('/^09\d{9}$/', (string) $value) !== 1) {
                            $bag->add($field, 'موبایل ایرانی نامعتبر — invalid Iranian mobile');
                        }
                        break;
                    default:
                        \Tavaan\Exception\ValidationRule\RuleExecution::raise('قاعدهٔ ناشناخته — unknown rule: ' . $name, ['rule' => $name]);
                }
            }
        }

        return $bag;
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.validator', version: '0.1.0', name: 'Validator', persianName: 'اعتبارسنج', layer: 2, phase: 390, group: 'validation', dependsOn: ['engine.error-bag']);
    }
}
