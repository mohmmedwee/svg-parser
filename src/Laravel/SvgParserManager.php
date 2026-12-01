<?php

declare(strict_types=1);

namespace Mohmmedwee\SvgParser\Laravel;

use Mohmmedwee\SvgParser\Dom\SvgDocument;
use Mohmmedwee\SvgParser\Flip\LayoutFlipper;
use Mohmmedwee\SvgParser\SvgParser;
use Mohmmedwee\SvgParser\Text\TextExtractor;
use Mohmmedwee\SvgParser\Text\TextTranslator;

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
