<?php

declare(strict_types=1);

namespace Mohmmedwee\SvgParser\Laravel\Facades;

use Mohmmedwee\SvgParser\Laravel\SvgParserManager;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \Mohmmedwee\SvgParser\SvgParser load(string $path)
 * @method static \Mohmmedwee\SvgParser\SvgParser fromString(string $xml)
 *
 * @see SvgParserManager
 */
final class SvgParser extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'svg-parser';
    }
}
