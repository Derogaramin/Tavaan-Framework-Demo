<?php

declare(strict_types=1);

namespace Tavaan\Plugins\RouterAttributeScanner;

use ReflectionAttribute;
use ReflectionClass;
use ReflectionMethod;
use Tavaan\Plugins\RouterAttributeScanner\Attribute\Route;
use Tavaan\Plugins\RouterAttributeScanner\Exceptions\RouterAttributeScannerException;

/**
 * پویشگر مسیرهای مبتنی بر ویژگی — با ReflectionAttribute.
 *
 * فهرستی از کلاس‌های کنترلر را می‌گیرد، متدهای عمومی را برای ویژگی
 * `attributeClass` (پیش‌فرض Route) پویش می‌کند و فهرستی از RouteDefinition
 * برمی‌گرداند. در فاز ۴ به RouterEngine::addRoute متصل می‌شود.
 */
final class RouteScanner
{
    /**
     * @param class-string $attributeClass FQCN ویژگی مسیر (پیش‌فرض Route).
     */
    public function __construct(
        private string $attributeClass = Route::class,
    ) {
    }

    /**
     * @param list<class-string> $classes
     * @return list<RouteDefinition>
     */
    public function scan(array $classes): array
    {
        $routes = [];
        foreach ($classes as $class) {
            if (!class_exists($class)) {
                RouterAttributeScannerException::raise("کلاس یافت نشد: {$class}", ['class' => $class]);
            }
            $rc = new ReflectionClass($class);
            foreach ($rc->getMethods(ReflectionMethod::IS_PUBLIC) as $rm) {
                if ($rm->isConstructor() || $rm->isStatic()) {
                    continue;
                }
                $attrs = $rm->getAttributes($this->attributeClass, ReflectionAttribute::IS_INSTANCEOF);
                foreach ($attrs as $attr) {
                    $route = $attr->newInstance();
                    $routes[] = new RouteDefinition(
                        method: $route->method,
                        path: $route->path,
                        handlerClass: $class,
                        handlerMethod: $rm->name,
                    );
                }
            }
        }

        return $routes;
    }

    /** @param list<class-string> $classes */
    public function count(array $classes): int
    {
        return count($this->scan($classes));
    }

    public function attributeClass(): string
    {
        return $this->attributeClass;
    }
}
