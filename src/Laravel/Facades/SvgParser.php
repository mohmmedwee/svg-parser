<?php

declare(strict_types=1);

namespace Ostah\SvgParser\Laravel\Facades;

use Ostah\SvgParser\Laravel\SvgParserManager;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \Ostah\SvgParser\SvgParser load(string $path)
 * @method static \Ostah\SvgParser\SvgParser fromString(string $xml)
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
