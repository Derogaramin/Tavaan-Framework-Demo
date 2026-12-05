<?php

declare(strict_types=1);

namespace Tavaan\Ecosystem;

use Tavaan\Manifest\DocId;

/**
 * نمونهٔ قالب‌نوع Kit (Type0106) — بستهٔ توزیع چندجزئی (موتور + ماژول + تم).
 * شناسهٔ DOC-KIT-01. Kit یک قرارداد بسته‌بندی است، نه کد اجرایی؛
 * فهرستی از شناسهٔ اجزای تشکیل‌دهنده را نگه می‌دارد.
 */
final class SampleKit
{
    public function id(): string
    {
        return 'kit.sample';
    }

    public function name(): string
    {
        return 'Sample Starter Kit';
    }

    public function version(): string
    {
        return '1.0.0';
    }

    public function docId(): string
    {
        return DocId::forKit(1);
    }

    /** @return list<string> شناسهٔ اجزای تشکیل‌دهندهٔ بسته */
    public function components(): array
    {
        return ['engine.router', 'engine.view', 'module.blog', 'theme.tavaan-official'];
    }
}
