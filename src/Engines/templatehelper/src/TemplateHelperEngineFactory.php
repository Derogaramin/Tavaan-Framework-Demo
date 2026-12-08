<?php

declare(strict_types=1);

namespace Tavaan\Engines\TemplateHelper;

use Tavaan\Engines\Asset\AssetEngine;
use Tavaan\Engines\Csrf\CsrfEngine;
use Tavaan\Engines\Translation\TranslationEngine;
use Tavaan\Engines\UrlGenerator\UrlGeneratorEngine;

/**
 * کارخانهٔ موتور دستیار قالب.
 *
 * وابستگی واقعی تزریق می‌شود: CsrfEngine (الزامی) + UrlGenerator/Asset/
 * Translation (اختیاری؛ هرگاه helper متناظر استفاده شود).
 * هیچ‌سازی بدون آرگومان مجاز نیست (رفع CSRF جعلی).
 */
final class TemplateHelperEngineFactory
{
    public static function create(
        CsrfEngine $csrf,
        ?UrlGeneratorEngine $url = null,
        ?AssetEngine $asset = null,
        ?TranslationEngine $translation = null,
    ): TemplateHelperEngine {
        return new TemplateHelperEngine($csrf, $url, $asset, $translation);
    }
}
