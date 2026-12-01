<?php

declare(strict_types=1);

namespace Ostah\SvgParser\Laravel;

use Ostah\SvgParser\Dom\SvgDocument;
use Ostah\SvgParser\Flip\LayoutFlipper;
use Ostah\SvgParser\SvgParser;
use Ostah\SvgParser\Text\TextExtractor;
use Ostah\SvgParser\Text\TextTranslator;

/**
 * Laravel container entry-point (bound as `svg-parser`).
 */
final class SvgParserManager
{
    public function __construct(
        private readonly TextExtractor $extractor,
        private readonly TextTranslator $translator,
        private readonly LayoutFlipper $flipper,
        private readonly string $defaultFlipDirection = 'rtl',
    ) {
    }

    public function load(string $path): SvgParser
    {
        return $this->make(SvgDocument::fromFile($path));
    }

    public function fromString(string $xml): SvgParser
    {
        return $this->make(SvgDocument::fromString($xml));
    }

    private function make(SvgDocument $document): SvgParser
    {
        return new SvgParser(
            $document,
            $this->extractor,
            $this->translator,
            $this->flipper,
            $this->defaultFlipDirection,
        );
    }
}
