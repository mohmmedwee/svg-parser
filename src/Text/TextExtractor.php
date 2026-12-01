<?php

declare(strict_types=1);

namespace Mohmmedwee\SvgParser\Text;

use DOMElement;
use DOMNode;
use DOMText;
use Mohmmedwee\SvgParser\Dom\SvgDocument;
use Mohmmedwee\SvgParser\Support\ScriptDetector;

final class TextExtractor
{
    public function __construct(
        private readonly ScriptDetector $scripts = new ScriptDetector(),
    ) {
    }

    /**
     * @return list<array{id:int,path:string,text:string,script:string}>
     */
    public function extract(SvgDocument $document): array
    {
        $results = [];
        $index = 0;
        $seen = [];

        foreach ($this->translatableElements($document) as $el) {
            $text = $this->ownText($el);
            if ($text === '') {
                continue;
            }

            $key = $this->elementPath($el) . "\0" . $text;
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;

            $results[] = [
                'id' => $index++,
                'path' => $this->elementPath($el),
                'text' => $text,
                'script' => $this->scripts->detect($text),
            ];
        }

        return $results;
    }

    /** @return iterable<DOMElement> */
    public function translatableElements(SvgDocument $document): iterable
    {
        $list = $document->xpath()->query(
            '//*[local-name()="text" or local-name()="tspan" or local-name()="textPath"]'
        );
        if ($list === false) {
            return;
        }

        foreach ($list as $el) {
            if (! $el instanceof DOMElement) {
                continue;
            }
            if ($this->ownText($el) === '') {
                continue;
            }

            $name = $el->localName ?: $el->nodeName;
            if ($name === 'text' && $this->hasTextChildElements($el) && ! $this->hasDirectTextLeaf($el)) {
                continue;
            }

            yield $el;
        }
    }

    /** @return iterable<DOMText> */
    public function textLeafNodes(SvgDocument $document): iterable
    {
        $list = $document->xpath()->query(
            '//*[local-name()="text" or local-name()="tspan" or local-name()="textPath"]'
        );
        if ($list === false) {
            return;
        }

        foreach ($list as $el) {
            if (! $el instanceof DOMElement) {
                continue;
            }
            foreach ($el->childNodes as $child) {
                if ($child instanceof DOMText) {
                    yield $child;
                }
            }
        }
    }

    public function ownText(DOMElement $el): string
    {
        $parts = [];
        foreach ($el->childNodes as $c) {
            if ($c instanceof DOMText) {
                $parts[] = $c->nodeValue ?? '';
            }
        }

        $text = trim(preg_replace('/\s+/u', ' ', implode('', $parts)) ?? '');
        if ($text === '' && ! $this->hasTextChildElements($el)) {
            $text = trim(preg_replace('/\s+/u', ' ', $el->textContent ?? '') ?? '');
        }

        return $text;
    }

    public function setOwnText(DOMElement $el, string $value, SvgDocument $document): void
    {
        $replaced = false;
        foreach ($el->childNodes as $c) {
            if ($c instanceof DOMText) {
                if (! $replaced) {
                    $c->nodeValue = $value;
                    $replaced = true;
                } else {
                    $c->nodeValue = '';
                }
            }
        }

        if (! $replaced) {
            $el->appendChild($document->dom()->createTextNode($value));
        }
    }

    public function elementPath(DOMNode $node): string
    {
        $parts = [];
        $cur = $node;
        while ($cur instanceof DOMElement) {
            $name = $cur->localName ?: $cur->nodeName;
            $id = $cur->hasAttribute('id') ? '#' . $cur->getAttribute('id') : '';
            $parts[] = $name . $id;
            $cur = $cur->parentNode;
        }

        return implode(' < ', $parts);
    }

    private function hasTextChildElements(DOMElement $el): bool
    {
        foreach ($el->childNodes as $c) {
            if (! $c instanceof DOMElement) {
                continue;
            }
            $n = $c->localName ?: $c->nodeName;
            if ($n === 'tspan' || $n === 'textPath' || $n === 'a') {
                return true;
            }
        }

        return false;
    }

    private function hasDirectTextLeaf(DOMElement $el): bool
    {
        foreach ($el->childNodes as $c) {
            if ($c instanceof DOMText && trim($c->nodeValue ?? '') !== '') {
                return true;
            }
        }

        return false;
    }
}
