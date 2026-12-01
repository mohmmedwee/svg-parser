<?php

declare(strict_types=1);

namespace Mohmmedwee\SvgParser\Exceptions;

final class InvalidTranslationMapException extends SvgParserException
{
    public static function empty(): self
    {
        return new self('Translation map is empty. Provide at least one source => target pair.');
    }

    public static function noUsableEntries(): self
    {
        return new self(
            'Translation map has no usable entries. Values must be strings or numbers.'
        );
    }
}
