<?php

declare(strict_types=1);

namespace Tavaan\Engines\Upload;

use Tavaan\Engines\File\FileEngine;

final class UploadEngineFactory
{
    public static function create(): UploadEngine
    {
        return new UploadEngine(new FileEngine());
    }
}
