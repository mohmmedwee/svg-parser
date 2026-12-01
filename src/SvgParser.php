<?php

declare(strict_types=1);

namespace Mohmmedwee\SvgParser;

use Mohmmedwee\SvgParser\Dom\SvgDocument;
use Mohmmedwee\SvgParser\Flip\LayoutFlipper;
use Mohmmedwee\SvgParser\Text\TextExtractor;
use Mohmmedwee\SvgParser\Text\TextTranslator;

/**
 * Fluent SVG extract / translate / LTR↔RTL flip API.
 *
 * Standalone:
 *   $svg = SvgParser::load('file.svg');
 *   $texts = $svg->extractTexts();
 *   $svg->translate($map)->flip('rtl')->save('out.svg');
 *
 * Laravel:
 *   use SvgParser;
 *   SvgParser::load($path)->translate($map)->flip()->save($out);
 */
final class SvgParser
{
    public function __construct(
        private SvgDocument $document,
        private readonly TextExtractor $extractor = new TextExtractor(),
        private readonly TextTranslator $translator = new TextTranslator(),
        private readonly LayoutFlipper $flipper = new LayoutFlipper(),
        private readonly string $defaultFlipDirection = 'rtl',
    ) {
    }

    public static function load(string $path): self
    {
        return new self(SvgDocument::fromFile($path));
    }

    public static function fromString(string $xml): self
    {
        return new self(SvgDocument::fromString($xml));
    }

    public function document(): SvgDocument
    {
        return $this->document;
    }

    public function getPath(): ?string
    {
        return $this->document->sourcePath();
    }

    /**
     * @return list<array{id:int,path:string,text:string,script:string}>
     */
    public function extractTexts(): array
    {
        return $this->extractor->extract($this->document);
    }

    /**
     * @param  array<array-key, mixed>  $map
     */
    public function translate(array $map): self
    {
        $this->translator->translate($this->document, $map);

        return $this;
    }

    public function flip(?string $direction = null): self
    {
        $this->flipper->flip($this->document, $direction ?? $this->defaultFlipDirection);

        return $this;
    }

    public function save(string $path): self
    {
        $this->document->save($path);

        return $this;
    }

    public function toXml(): string
    {
        return $this->document->toXml();
    }
}
