<?php

declare(strict_types=1);

namespace Mohmmedwee\SvgParser\Exceptions;

final class SvgSaveException extends SvgParserException
{
    public static function forPath(string $path): self
    {
        return new self("Failed to save SVG to: {$path}");
    }

    public static function emptyPath(): self
    {
        return new self('Cannot save SVG: output path is empty.');
    }
}
