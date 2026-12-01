<?php

declare(strict_types=1);

namespace Mohmmedwee\SvgParser\Dom;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Mohmmedwee\SvgParser\Exceptions\InvalidSvgException;

final class SvgDocument
{
    public const SVG_NS = 'http://www.w3.org/2000/svg';
    public const XLINK_NS = 'http://www.w3.org/1999/xlink';

    private DOMDocument $dom;
    private DOMXPath $xpath;
    private ?string $sourcePath;

    private function __construct(DOMDocument $dom, ?string $sourcePath = null)
    {
        $this->dom = $dom;
        $this->sourcePath = $sourcePath;
        $this->xpath = new DOMXPath($dom);
        $this->xpath->registerNamespace('svg', self::SVG_NS);
        $this->xpath->registerNamespace('xlink', self::XLINK_NS);
    }

    public static function fromFile(string $path): self
    {
        if (! is_readable($path)) {
            throw new InvalidSvgException("Cannot read SVG file: {$path}");
        }

        $xml = file_get_contents($path);
        if ($xml === false) {
            throw new InvalidSvgException("Cannot read SVG file: {$path}");
        }

        return self::fromString($xml, $path);
    }

    public static function fromString(string $xml, ?string $sourcePath = null): self
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = true;
        $dom->formatOutput = false;

        if (! $dom->loadXML($xml, LIBXML_NOERROR | LIBXML_NOWARNING)) {
            throw new InvalidSvgException(
                $sourcePath !== null
                    ? "Failed to parse SVG: {$sourcePath}"
                    : 'Failed to parse SVG string'
            );
        }

        return new self($dom, $sourcePath);
    }

    public function dom(): DOMDocument
    {
        return $this->dom;
    }

    public function xpath(): DOMXPath
    {
        return $this->xpath;
    }

    public function root(): ?DOMElement
    {
        $root = $this->dom->documentElement;

        return $root instanceof DOMElement ? $root : null;
    }

    public function sourcePath(): ?string
    {
        return $this->sourcePath;
    }

    public function save(string $path): void
    {
        $this->dom->encoding = 'UTF-8';
        $this->dom->save($path);
    }

    public function toXml(): string
    {
        $this->dom->encoding = 'UTF-8';

        return (string) $this->dom->saveXML();
    }
}
