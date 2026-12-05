<?php

declare(strict_types=1);

namespace Tavaan\Engines\Xml;

final class XmlEngineFactory
{
    public static function create(): XmlEngine
    {
        return new XmlEngine();
    }
}
