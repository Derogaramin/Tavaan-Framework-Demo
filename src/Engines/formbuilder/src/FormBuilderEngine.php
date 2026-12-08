<?php

declare(strict_types=1);

namespace Tavaan\Engines\FormBuilder;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Csrf\CsrfEngine;
use Tavaan\Engines\ErrorBag\ErrorBagEngine;

/**
 * موتور ۱۰۳ — Form Builder: سازندهٔ فرم امن (phase ۵۶۵، presentation).
 *
 * خروجی HTML همواره htmlspecialchars (ENT_QUOTES) escape می‌شود (حفظ انضباط).
 *
 * HIGH (گروه ۷b): CsrfEngine تزریق می‌شود — open() خودکار فیلد _csrf_token را
 * برای متدهای غیر GET می‌افزاید + _method spoofing برای PUT/PATCH/DELETE.
 * ErrorBag binding با withErrors() + repopulation با old(). انواع فیلد گسترش
 * یافت: select/textarea/checkbox/radio/label/button.
 *
 * وابستگی: engine.csrf (real DI) — وابستگی‌های phantom view/validator حذف شد.
 */
final class FormBuilderEngine extends AbstractEngine
{
    /** @var array<string, mixed> دادهٔ ورودی قبلی برای repopulation */
    private array $old = [];

    /** @var ErrorBagEngine|null کیسهٔ خطا برای نمایش پیام زیر فیلد */
    private ?ErrorBagEngine $errors = null;

    public function __construct(private readonly CsrfEngine $csrf)
    {
    }

    /**
     * باز کردن فرم: action + method + attributes.
     * HTML فقط GET/POST را می‌پذیرد؛ PUT/PATCH/DELETE به‌صورت method=POST +
     * فیلد _method spoofing نمایش داده می‌شوند. برای متدهای غیر GET، فیلد
     * _csrf_token (از Csrf) خودکار افزوده می‌شود.
     * @param array<string, string> $attributes
     */
    public function open(string $action, string $method = 'POST', array $attributes = []): string
    {
        $upper = strtoupper($method);
        $spoofed = in_array($upper, ['PUT', 'PATCH', 'DELETE'], true);
        // فرم همواره GET یا POST است (محدودیت HTML)؛ افعال دیگر با _method جعل می‌شوند.
        $formMethod = $upper === 'GET' ? 'GET' : 'POST';
        $html = '<form action="' . htmlspecialchars($action, \ENT_QUOTES, 'UTF-8') . '" method="'
            . htmlspecialchars($formMethod, \ENT_QUOTES, 'UTF-8') . '"'
            . $this->renderAttrs($attributes) . '>';
        if ($formMethod !== 'GET') {
            $html .= $this->csrf->field();
        }
        if ($spoofed) {
            $html .= $this->methodField($upper);
        }

        return $html;
    }

    public function close(): string
    {
        return '</form>';
    }

    /** فیلد _method spoofing (hidden). */
    public function methodField(string $method): string
    {
        return '<input type="hidden" name="_method" value="' . htmlspecialchars(strtoupper($method), \ENT_QUOTES, 'UTF-8') . '">';
    }

    /**
     * ورودی متنی/عددی با label اختیاری + repopulation از old + خطای ErrorBag.
     * مقدار همواره escape می‌شود.
     */
    public function input(string $name, string $type = 'text', ?string $value = null, ?string $label = null): string
    {
        $value = $this->oldValue($name, $value);
        $html = $this->label($name, $label);
        $html .= '<input type="' . htmlspecialchars($type, \ENT_QUOTES, 'UTF-8') . '" name="'
            . htmlspecialchars($name, \ENT_QUOTES, 'UTF-8') . '" id="'
            . htmlspecialchars($name, \ENT_QUOTES, 'UTF-8') . '" value="'
            . htmlspecialchars((string) $value, \ENT_QUOTES, 'UTF-8') . '">';

        return $html . $this->errorFor($name);
    }

    public function hidden(string $name, string $value): string
    {
        return '<input type="hidden" name="' . htmlspecialchars($name, \ENT_QUOTES, 'UTF-8')
            . '" id="' . htmlspecialchars($name, \ENT_QUOTES, 'UTF-8') . '" value="'
            . htmlspecialchars($value, \ENT_QUOTES, 'UTF-8') . '">';
    }

    /**
     * select با گزینه‌ها؛ مقدار انتخابی همواره escape. option value/content escape.
     * @param array<string, string>|list<string> $options
     */
    public function select(string $name, array $options, mixed $selected = null, ?string $label = null): string
    {
        $selected = $this->oldValue($name, $selected);
        $html = $this->label($name, $label);
        $html .= '<select name="' . htmlspecialchars($name, \ENT_QUOTES, 'UTF-8') . '" id="'
            . htmlspecialchars($name, \ENT_QUOTES, 'UTF-8') . '">';
        foreach ($options as $value => $labelText) {
            $optValue = is_int($value) ? (string) $labelText : (string) $value;
            $optLabel = (string) $labelText;
            $isSelected = ((string) $selected) === $optValue ? ' selected' : '';
            $html .= '<option value="' . htmlspecialchars($optValue, \ENT_QUOTES, 'UTF-8') . '"'
                . $isSelected . '>' . htmlspecialchars($optLabel, \ENT_QUOTES, 'UTF-8') . '</option>';
        }
        $html .= '</select>';

        return $html . $this->errorFor($name);
    }

    /** textarea با محتوای escape (ضد </textarea> breakout) + repopulation. */
    public function textarea(string $name, ?string $value = null, ?string $label = null): string
    {
        $value = (string) $this->oldValue($name, $value);
        $html = $this->label($name, $label);
        $html .= '<textarea name="' . htmlspecialchars($name, \ENT_QUOTES, 'UTF-8') . '" id="'
            . htmlspecialchars($name, \ENT_QUOTES, 'UTF-8') . '">'
            . htmlspecialchars($value, \ENT_QUOTES, 'UTF-8') . '</textarea>';

        return $html . $this->errorFor($name);
    }

    /** checkbox با value و checked اختیاری. */
    public function checkbox(string $name, string $value, bool $checked = false, ?string $label = null): string
    {
        $html = '<input type="checkbox" name="' . htmlspecialchars($name, \ENT_QUOTES, 'UTF-8')
            . '" value="' . htmlspecialchars($value, \ENT_QUOTES, 'UTF-8') . '"'
            . ($checked ? ' checked' : '') . '>';
        if ($label !== null) {
            $html .= ' <label>' . htmlspecialchars($label, \ENT_QUOTES, 'UTF-8') . '</label>';
        }

        return $html;
    }

    /** radio با value و checked اختیاری. */
    public function radio(string $name, string $value, bool $checked = false, ?string $label = null): string
    {
        $html = '<input type="radio" name="' . htmlspecialchars($name, \ENT_QUOTES, 'UTF-8')
            . '" value="' . htmlspecialchars($value, \ENT_QUOTES, 'UTF-8') . '"'
            . ($checked ? ' checked' : '') . '>';
        if ($label !== null) {
            $html .= ' <label>' . htmlspecialchars($label, \ENT_QUOTES, 'UTF-8') . '</label>';
        }

        return $html;
    }

    /** برچسب فیلد. */
    public function label(string $name, ?string $text): string
    {
        if ($text === null) {
            return '';
        }

        return '<label for="' . htmlspecialchars($name, \ENT_QUOTES, 'UTF-8') . '">'
            . htmlspecialchars($text, \ENT_QUOTES, 'UTF-8') . '</label>';
    }

    /** دکمه با type (button/submit/reset). */
    public function button(string $label, string $type = 'button'): string
    {
        return '<button type="' . htmlspecialchars($type, \ENT_QUOTES, 'UTF-8') . '">'
            . htmlspecialchars($label, \ENT_QUOTES, 'UTF-8') . '</button>';
    }

    public function submit(string $label = 'ثبت'): string
    {
        return $this->button($label, 'submit');
    }

    /** repopulation: تنظیم دادهٔ ورودی قبلی (fluent). @param array<string, mixed> $oldInput */
    public function old(array $oldInput): self
    {
        $this->old = $oldInput;

        return $this;
    }

    /** binding کیسهٔ خطا (fluent)؛ input/select/textarea پیام خطا را زیر فیلد می‌گذارد. */
    public function withErrors(?ErrorBagEngine $bag): self
    {
        $this->errors = $bag;

        return $this;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.form-builder',
            version: '0.1.0',
            name: 'Form Builder',
            persianName: 'سازندهٔ فرم',
            layer: 2,
            phase: 565,
            group: 'presentation',
            dependsOn: ['engine.csrf'],
        );
    }

    // --- کمکی (private) ---

    /** رندر attributes با escape نام/مقدار. @param array<string, string> $attributes */
    private function renderAttrs(array $attributes): string
    {
        $html = '';
        foreach ($attributes as $k => $v) {
            $html .= ' ' . htmlspecialchars((string) $k, \ENT_QUOTES, 'UTF-8') . '="'
                . htmlspecialchars((string) $v, \ENT_QUOTES, 'UTF-8') . '"';
        }

        return $html;
    }

    /** مقدار نهایی فیلد: اولویت با old (repopulation)، سپس مقدار پیش‌فرض. */
    private function oldValue(string $name, mixed $value): mixed
    {
        if (array_key_exists($name, $this->old)) {
            return $this->old[$name];
        }

        return $value;
    }

    /** پیام خطای فیلد از ErrorBag (اگر موجود)؛ escape شده. */
    private function errorFor(string $name): string
    {
        if ($this->errors === null) {
            return '';
        }
        $msg = $this->errors->first($name);
        if ($msg === null) {
            return '';
        }

        return '<span class="error">' . htmlspecialchars($msg, \ENT_QUOTES, 'UTF-8') . '</span>';
    }
}
