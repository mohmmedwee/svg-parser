<?php

declare(strict_types=1);

namespace Mohmmedwee\SvgParser\Exceptions;

final class SvgFileNotFoundException extends SvgParserException
{
    public static function forPath(string $path): self
    {
        return new self("SVG file not found or not readable: {$path}");
    }
}
