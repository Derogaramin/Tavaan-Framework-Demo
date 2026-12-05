<?php

declare(strict_types=1);

namespace Tavaan\Engines\Upload;

final class UploadEngineFactory
{
    public static function create(): UploadEngine
    {
        return new UploadEngine();
    }
}
