<?php

declare(strict_types=1);

namespace Tavaan\Engines\Validator;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\ErrorBag\ErrorBagEngine;
use Tavaan\Exception\ValidationRule\RuleExecution;

/**
 * موتور ۱۱۷ — Validator: اعتبارسنجی قاعده‌محور گسترش‌پذیر (phase 390، validation).
 *
 * قواعد در ValidationRules trait (هر قاعده یک متد خصوصی). شکست قاعده = خطا در
 * ErrorBag (نه استثنا)؛ قاعدهٔ ناشناخته = RuleExecution. خروجی ErrorBag نوع‌دار
 * (درجا ساخته می‌شود — نوع بازگشتی، نه وابستگی بوت). مولد روان make()؛ قاعدهٔ
 * سفارشی extend()؛ اعتبارسنجی فایل validateFiles(). وابستگی: [] (Validator
 * phase 390 < ErrorBag 400 = وابستگی معکوس فازی حذف).
 */
final class ValidatorEngine extends AbstractEngine
{
    use ValidationRules;

    /** @var array<string, callable> */
    private array $extensions = [];

    /**
     * @param array<string, mixed> $data
     * @param array<string, list<string>> $rules
     */
    public function validate(array $data, array $rules): ErrorBagEngine
    {
        $bag = new ErrorBagEngine();
        foreach ($rules as $field => $fieldRules) {
            $value = $data[$field] ?? null;
            $present = $value !== null && $value !== '';
            foreach ($fieldRules as $rule) {
                $parsed = ValidationRule::parse((string) $rule);
                // قواعد اختیاری معیوق هنگام غیبت فیلد رد می‌شوند؛ اما قاعدهٔ
                // ناشناخته همیشه دیسپچ می‌شود تا RuleExecution پرتاب شود.
                if (!$present && $parsed->name !== 'required' && $this->isKnownRule($parsed->name)) {
                    continue;
                }
                $this->dispatch($parsed->name, $field, $value, $parsed->param, $data, $bag);
            }
        }

        return $bag;
    }

    /** مولد روان: make($data) → ValidatorBuilder. @param array<string, mixed> $data */
    public function make(array $data): ValidatorBuilder
    {
        return new ValidatorBuilder($this, $data);
    }

    /** ثبت قاعدهٔ سفارشی: fn(field, value, param, data, bag): void. */
    public function extend(string $name, callable $fn): void
    {
        $this->extensions[$name] = $fn;
    }

    /**
     * اعتبارسنجی فایل‌های آپلودی: اندازه (max KB) و mime (allowlist با جداشکننده ،).
     *
     * @param array<string, array{name:string,type:string,tmp_name:string,size:int,error:int}> $files
     * @param array<string, list<string>> $rules
     */
    public function validateFiles(array $files, array $rules): ErrorBagEngine
    {
        $bag = new ErrorBagEngine();
        foreach ($rules as $field => $fieldRules) {
            $file = $files[$field] ?? null;
            if ($file === null) {
                continue;
            }
            foreach ($fieldRules as $rule) {
                $parsed = ValidationRule::parse((string) $rule);
                $this->dispatchFile($parsed->name, $field, $file, $parsed->param, $bag);
            }
        }

        return $bag;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.validator',
            version: '0.1.0',
            name: 'Validator',
            persianName: 'اعتبارسنج',
            layer: 2,
            phase: 390,
            group: 'validation',
            dependsOn: [],
        );
    }

    /** @param array{name:string,type:string,tmp_name:string,size:int,error:int} $file */
    private function dispatchFile(string $name, string $field, array $file, ?string $param, ErrorBagEngine $bag): void
    {
        match ($name) {
            'max' => $this->validateFileSize($field, $file, $param, $bag),
            'mime' => $this->validateFileMime($field, $file, $param, $bag),
            default => RuleExecution::raise('قاعدهٔ فایل ناشناخته — unknown file rule: ' . $name, ['rule' => $name]),
        };
    }

    /** @param array{size:int} $file */
    private function validateFileSize(string $field, array $file, ?string $param, ErrorBagEngine $bag): void
    {
        $maxKb = (int) $param;
        if ($file['size'] > $maxKb * 1024) {
            $bag->add($field, 'اندازهٔ فایل بیش از حد — file exceeds ' . $maxKb . 'KB');
        }
    }

    /** @param array{tmp_name:string,type:string} $file */
    private function validateFileMime(string $field, array $file, ?string $param, ErrorBagEngine $bag): void
    {
        $allowed = explode(',', (string) $param);
        $mime = $this->detectMime($file);
        if (!in_array($mime, $allowed, true)) {
            $bag->add($field, 'mime نامجاز — mime not allowed: ' . $mime);
        }
    }

    /** تشخیص mime با finfo (یا fallback به فیلد type). @param array{tmp_name:string,type:string} $file */
    private function detectMime(array $file): string
    {
        if (is_file($file['tmp_name']) && function_exists('finfo_open')) {
            $finfo = finfo_open(\FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $detected = finfo_file($finfo, $file['tmp_name']);
                finfo_close($finfo);
                if (is_string($detected) && $detected !== '') {
                    return $detected;
                }
            }
        }

        return (string) ($file['type'] ?? '');
    }
}
