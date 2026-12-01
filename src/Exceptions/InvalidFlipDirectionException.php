<?php

declare(strict_types=1);

namespace Mohmmedwee\SvgParser\Exceptions;

final class InvalidFlipDirectionException extends SvgParserException
{
    public static function for(string $direction): self
    {
        return new self(
            "Invalid flip direction \"{$direction}\". Allowed values: rtl, ltr."
        );
    }
}
