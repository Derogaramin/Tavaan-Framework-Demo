<?php

declare(strict_types=1);

namespace Tavaan\Themes\Official;

use Tavaan\Core\Contracts\LifecycleContract;
use Tavaan\Core\Contracts\Manifest;
use Tavaan\Core\Contracts\ThemeContract;
use Tavaan\Themes\Official\Exceptions\OfficialException;

/**
 * تم رسمی Tavaan — هویت رابط کاربری با چیدمان و نواحی و بلوک.
 *
 * چیدمان پیش‌فرض (header/main/sidebar/footer)، رندرکنندهٔ ThemeRenderer، و
 * قرارگیری بلوک‌ها در نواحی. در فاز ۴ به ViewEngine و بلوک‌های کیت CMS متصل می‌شود.
 */
final class Official implements ThemeContract, OfficialContract
{
    private string $state = LifecycleContract::STATE_NEW;
    private Layout $layout;
    private ThemeRenderer $renderer;

    /** @var list<ThemeBlock> */
    private array $blocks = [];

    public function __construct(?Layout $layout = null)
    {
        $this->layout = $layout ?? Layout::default();
        $this->renderer = new ThemeRenderer();
    }

    public function register(): void
    {
        $this->state = LifecycleContract::STATE_REGISTERED;
    }

    public function boot(): void
    {
        $this->state = LifecycleContract::STATE_BOOTED;
    }

    public function shutdown(): void
    {
        $this->state = LifecycleContract::STATE_SHUTDOWN;
    }

    public function state(): string
    {
        return $this->state;
    }

    public function isHealthy(): bool
    {
        return $this->state === LifecycleContract::STATE_BOOTED;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'theme.official',
            version: '0.2.0',
            name: 'Official',
            persianName: 'تم رسمی',
        );
    }

    public function layout(): Layout
    {
        return $this->layout;
    }

    public function placeBlock(ThemeBlock $block): void
    {
        if (!$this->layout->hasRegion($block->region)) {
            OfficialException::raise("ناحیه یافت نشد: {$block->region}", ['region' => $block->region]);
        }
        $this->blocks[] = $block;
    }

    public function render(): string
    {
        return $this->renderer->renderLayout($this->layout, $this->blocks);
    }

    public function blockCount(): int
    {
        return count($this->blocks);
    }
}
