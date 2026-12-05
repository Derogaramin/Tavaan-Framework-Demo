<?php

declare(strict_types=1);

namespace Tavaan\Themes\Official\View;

use Tavaan\Themes\Official\Exceptions\OfficialException;
use Tavaan\Themes\Official\Layout;
use Tavaan\Themes\Official\ThemeBlock;
use Tavaan\Themes\Official\ThemeRenderer;

/**
 * رندرکنندهٔ ویو (فاز ۳ نقشه‌راه) — قالب‌های PHP را در چیدمان تم official می‌بافد.
 *
 * هر ویو فایل `.phtml` در دایرکتوری ویوهاست؛ داده‌ها با extract در دسترس قالب قرار
 * می‌گیرند. خروجی ویو در ناحیهٔ main، و بلوک‌های هویت/کپی‌رایت در header/footer
 * قرار می‌گیرند. renderPage یک سند HTML کامل برمی‌گرداند.
 */
final class ViewRenderer
{
    public function __construct(
        private string $viewsDir,
        private ?Layout $layout = null,
    ) {
    }

    /** رندر ویو در چیدمان تم (بدون پوشش <html>). */
    public function render(string $view, array $data = []): string
    {
        $main = $this->renderTemplate($view, $data);
        $layout = $this->layout ?? Layout::default();
        $blocks = [
            new ThemeBlock('logo', 'header', '<strong>تاوان</strong>'),
            new ThemeBlock('content', 'main', $main),
            new ThemeBlock('copy', 'footer', '<small>۱۴۰۴ — تاوان</small>'),
        ];

        return (new ThemeRenderer())->renderLayout($layout, $blocks);
    }

    /** رندر ویو به‌صورت سند HTML کامل (RTL، واکنش‌گرا). */
    public function renderPage(string $view, array $data = []): string
    {
        $body = $this->render($view, $data);

        return '<!doctype html><html lang="fa" dir="rtl"><head>'
            . '<meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>تاوان</title>'
            . '<style>body{font-family:Vazir,sans-serif;max-width:42rem;margin:auto;padding:1.5rem;line-height:1.6}'
            . '.layout{border:1px solid #ddd;padding:1rem;border-radius:.5rem}'
            . '.region{padding:.5rem;border-bottom:1px dashed #eee}.region.footer{border-bottom:0}'
            . 'a{color:#06c}table{width:100%;border-collapse:collapse}td,th{padding:.4rem;border:1px solid #eee;text-align:right}</style>'
            . '</head><body>' . $body . '</body></html>';
    }

    private function renderTemplate(string $view, array $data): string
    {
        $file = $this->viewsDir . '/' . $view . '.phtml';
        if (!is_file($file)) {
            OfficialException::raise("ویو یافت نشد: {$view}", ['view' => $view]);
        }
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;

        return (string) ob_get_clean();
    }
}
