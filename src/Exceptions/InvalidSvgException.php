<?php

declare(strict_types=1);

namespace Mohmmedwee\SvgParser\Exceptions;

final class InvalidSvgException extends SvgParserException
{
    public static function forPath(string $path): self
    {
        return new self("Failed to parse SVG file: {$path}");
    }

    public static function forString(): self
    {
        return new self('Failed to parse SVG string: content is not valid XML/SVG.');
    }

    public static function missingRoot(): self
    {
        return new self('Invalid SVG: document has no root <svg> element.');
    }

    public static function emptyContent(): self
    {
        return new self('Invalid SVG: content is empty.');
    }
}
