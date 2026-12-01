<?php

declare(strict_types=1);

namespace Mohmmedwee\SvgParser\Dom;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Mohmmedwee\SvgParser\Exceptions\InvalidSvgException;
use Mohmmedwee\SvgParser\Exceptions\SvgFileNotFoundException;
use Mohmmedwee\SvgParser\Exceptions\SvgSaveException;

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
        if ($path === '' || ! is_file($path) || ! is_readable($path)) {
            throw SvgFileNotFoundException::forPath($path);
        }

        $xml = file_get_contents($path);
        if ($xml === false) {
            throw SvgFileNotFoundException::forPath($path);
        }

        return self::fromString($xml, $path);
    }

    public static function fromString(string $xml, ?string $sourcePath = null): self
    {
        if (trim($xml) === '') {
            throw InvalidSvgException::emptyContent();
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = true;
        $dom->formatOutput = false;

        if (! $dom->loadXML($xml, LIBXML_NOERROR | LIBXML_NOWARNING)) {
            throw $sourcePath !== null
                ? InvalidSvgException::forPath($sourcePath)
                : InvalidSvgException::forString();
        }

        $root = $dom->documentElement;
        if (! $root instanceof DOMElement) {
            throw InvalidSvgException::missingRoot();
        }

        $name = strtolower($root->localName ?: $root->nodeName);
        if ($name !== 'svg') {
            throw InvalidSvgException::missingRoot();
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

    public function root(): DOMElement
    {
        $root = $this->dom->documentElement;
        if (! $root instanceof DOMElement) {
            throw InvalidSvgException::missingRoot();
        }

        return $root;
    }

    public function sourcePath(): ?string
    {
        return $this->sourcePath;
    }

    public function save(string $path): void
    {
        if (trim($path) === '') {
            throw SvgSaveException::emptyPath();
        }

        $dir = dirname($path);
        if ($dir !== '' && $dir !== '.' && ! is_dir($dir)) {
            throw SvgSaveException::forPath($path);
        }

        $this->dom->encoding = 'UTF-8';
        $result = $this->dom->save($path);

        if ($result === false) {
            throw SvgSaveException::forPath($path);
        }
    }

    public function toXml(): string
    {
        $this->dom->encoding = 'UTF-8';
        $xml = $this->dom->saveXML();

        if ($xml === false || $xml === '') {
            throw InvalidSvgException::forString();
        }

        return $xml;
    }
}
