<?php

declare(strict_types=1);

namespace Mohmmedwee\SvgParser\Flip;

use DOMElement;
use DOMNode;
use Mohmmedwee\SvgParser\Dom\SvgDocument;
use Mohmmedwee\SvgParser\Support\LengthParser;
use Mohmmedwee\SvgParser\Support\ScriptDetector;

/**
 * Horizontal layout flip for RTL/LTR using a mirror group + text unmirror.
 */
final class LayoutFlipper
{
    private const FLIP_ROOT_ATTR = 'data-svg-flip-root';
    private const UNMIRROR_ATTR = 'data-svg-unmirror';

    private const SKIP_MIRROR = [
        'defs', 'metadata', 'title', 'desc', 'style', 'script',
        'namedview', 'perspective',
    ];

    public function __construct(
        private readonly LengthParser $lengths = new LengthParser(),
        private readonly ScriptDetector $scripts = new ScriptDetector(),
    ) {
    }

    public function flip(SvgDocument $document, string $direction): void
    {
        $direction = strtolower($direction);
        if (! in_array($direction, ['rtl', 'ltr'], true)) {
            throw new \InvalidArgumentException('Direction must be rtl or ltr');
        }

        $root = $document->root();
        if ($root === null) {
            return;
        }

        $already = $root->getAttribute('data-flip');
        $mirrored = $this->findFlipRoots($document) !== [];

        if ($mirrored) {
            $this->removeAllMirrors($document);
            if ($already === $direction) {
                $root->removeAttribute('data-flip');
                $this->clearManagedDirections($document);

                return;
            }
        }

        $this->mirrorSvgElement($document, $root);
        $this->unmirrorDefsText($document);
        $root->setAttribute('data-flip', $direction);
        $this->applyScriptDirections($document, $direction);
    }

    private function mirrorSvgElement(SvgDocument $document, DOMElement $svg): void
    {
        foreach ($svg->childNodes as $child) {
            if ($child instanceof DOMElement && $child->hasAttribute(self::FLIP_ROOT_ATTR)) {
                return;
            }
        }

        [$minX, $width] = $this->viewportX($document, $svg);
        if ($width <= 0) {
            return;
        }

        $ns = $svg->namespaceURI ?: SvgDocument::SVG_NS;
        $g = $document->dom()->createElementNS($ns, 'g');
        $g->setAttribute(self::FLIP_ROOT_ATTR, '1');
        $g->setAttribute(
            'transform',
            'translate(' . $this->lengths->format(2 * $minX + $width) . ',0) scale(-1,1)'
        );

        $toMove = [];
        foreach (iterator_to_array($svg->childNodes) as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }
            $name = strtolower($child->localName ?: $child->nodeName);
            if (in_array($name, self::SKIP_MIRROR, true)) {
                continue;
            }
            $toMove[] = $child;
        }

        if ($toMove === []) {
            return;
        }

        $insertAfter = null;
        foreach ($svg->childNodes as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }
            $name = strtolower($child->localName ?: $child->nodeName);
            if (in_array($name, self::SKIP_MIRROR, true)) {
                $insertAfter = $child;
            }
        }

        if ($insertAfter !== null && $insertAfter->nextSibling !== null) {
            $svg->insertBefore($g, $insertAfter->nextSibling);
        } elseif ($insertAfter !== null) {
            $svg->appendChild($g);
        } else {
            $svg->insertBefore($g, $svg->firstChild);
        }

        foreach ($toMove as $child) {
            $g->appendChild($child);
        }

        $texts = $document->xpath()->query('.//*[local-name()="text"]', $g);
        if ($texts !== false) {
            foreach ($texts as $textEl) {
                if ($textEl instanceof DOMElement) {
                    $this->unmirrorText($document, $textEl, $ns);
                }
            }
        }
    }

    private function unmirrorDefsText(SvgDocument $document): void
    {
        $ns = SvgDocument::SVG_NS;
        $texts = $document->xpath()->query(
            '//*[local-name()="defs"]//*[local-name()="text"]'
            . ' | //*[local-name()="symbol"]//*[local-name()="text"]'
            . ' | //*[local-name()="marker"]//*[local-name()="text"]'
        );
        if ($texts === false) {
            return;
        }

        foreach ($texts as $textEl) {
            if ($textEl instanceof DOMElement) {
                $this->unmirrorText($document, $textEl, $ns);
            }
        }
    }

    private function unmirrorText(SvgDocument $document, DOMElement $textEl, string $ns): void
    {
        if ($this->hasUnmirrorAncestor($textEl)) {
            return;
        }

        [$x, $y] = $this->textAnchorPoint($textEl);

        $wrap = $document->dom()->createElementNS($ns, 'g');
        $wrap->setAttribute(self::UNMIRROR_ATTR, '1');
        $wrap->setAttribute(
            'transform',
            sprintf(
                'translate(%s %s) scale(-1 1) translate(%s %s)',
                $this->lengths->format($x),
                $this->lengths->format($y),
                $this->lengths->format(-$x),
                $this->lengths->format(-$y)
            )
        );

        $script = $this->scripts->detect($textEl->textContent ?? '');
        if ($script !== 'rtl' && ! $this->containsTextPath($textEl)) {
            $this->swapTextAnchor($textEl);
        }

        if ($textEl->hasAttribute('transform')) {
            $existing = $textEl->getAttribute('transform');
            $textEl->removeAttribute('transform');
            $inner = $document->dom()->createElementNS($ns, 'g');
            $inner->setAttribute('transform', $existing);
            $textEl->parentNode?->insertBefore($wrap, $textEl);
            $wrap->appendChild($inner);
            $inner->appendChild($textEl);

            return;
        }

        $textEl->parentNode?->insertBefore($wrap, $textEl);
        $wrap->appendChild($textEl);
    }

    private function containsTextPath(DOMElement $textEl): bool
    {
        foreach ($textEl->childNodes as $child) {
            if ($child instanceof DOMElement && ($child->localName ?: $child->nodeName) === 'textPath') {
                return true;
            }
        }

        return false;
    }

    private function swapTextAnchor(DOMElement $textEl): void
    {
        $current = $textEl->hasAttribute('text-anchor')
            ? $textEl->getAttribute('text-anchor')
            : 'start';

        if (! $textEl->hasAttribute('data-svg-anchor-orig')) {
            $textEl->setAttribute(
                'data-svg-anchor-orig',
                $textEl->hasAttribute('text-anchor') ? $current : ''
            );
        }

        $textEl->setAttribute('text-anchor', match ($current) {
            'start', 'left' => 'end',
            'end', 'right' => 'start',
            default => $current,
        });

        foreach ($textEl->childNodes as $child) {
            if ($child instanceof DOMElement
                && ($child->localName ?: $child->nodeName) === 'tspan'
                && $child->hasAttribute('text-anchor')) {
                $this->swapTextAnchor($child);
            }
        }
    }

    private function restoreTextAnchors(SvgDocument $document): void
    {
        $list = $document->xpath()->query('//*[@data-svg-anchor-orig]');
        if ($list === false) {
            return;
        }

        foreach (iterator_to_array($list) as $el) {
            if (! $el instanceof DOMElement) {
                continue;
            }
            $orig = $el->getAttribute('data-svg-anchor-orig');
            if ($orig === '') {
                $el->removeAttribute('text-anchor');
            } else {
                $el->setAttribute('text-anchor', $orig);
            }
            $el->removeAttribute('data-svg-anchor-orig');
        }
    }

    private function hasUnmirrorAncestor(DOMNode $node): bool
    {
        $cur = $node->parentNode;
        while ($cur instanceof DOMElement) {
            if ($cur->hasAttribute(self::UNMIRROR_ATTR)) {
                return true;
            }
            $cur = $cur->parentNode;
        }

        return false;
    }

    /** @return array{0:float,1:float} */
    private function textAnchorPoint(DOMElement $textEl): array
    {
        $x = $this->lengths->parse($textEl->getAttribute('x'));
        $y = $this->lengths->parse($textEl->getAttribute('y'));

        if ($x === null || $y === null) {
            foreach ($textEl->childNodes as $child) {
                if (! $child instanceof DOMElement) {
                    continue;
                }
                if (($child->localName ?: $child->nodeName) !== 'tspan') {
                    continue;
                }
                $x ??= $this->lengths->parse($child->getAttribute('x'));
                $y ??= $this->lengths->parse($child->getAttribute('y'));
            }
        }

        return [$x ?? 0.0, $y ?? 0.0];
    }

    /** @return list<DOMElement> */
    private function findFlipRoots(SvgDocument $document): array
    {
        $list = $document->xpath()->query('//*[@' . self::FLIP_ROOT_ATTR . '="1"]');
        if ($list === false) {
            return [];
        }

        $out = [];
        foreach ($list as $n) {
            if ($n instanceof DOMElement) {
                $out[] = $n;
            }
        }

        return $out;
    }

    private function removeAllMirrors(SvgDocument $document): void
    {
        $this->restoreTextAnchors($document);

        $unmirrors = $document->xpath()->query('//*[@' . self::UNMIRROR_ATTR . '="1"]');
        if ($unmirrors !== false) {
            $nodes = iterator_to_array($unmirrors);
            usort($nodes, static function ($a, $b) {
                return strlen((string) $b->getNodePath()) <=> strlen((string) $a->getNodePath());
            });
            foreach ($nodes as $wrap) {
                if ($wrap instanceof DOMElement) {
                    $this->unwrapElement($wrap);
                }
            }
        }

        foreach ($this->findFlipRoots($document) as $flipRoot) {
            $this->unwrapElement($flipRoot);
        }
    }

    private function unwrapElement(DOMElement $el): void
    {
        $parent = $el->parentNode;
        if ($parent === null) {
            return;
        }
        while ($el->firstChild !== null) {
            $parent->insertBefore($el->firstChild, $el);
        }
        $parent->removeChild($el);
    }

    private function applyScriptDirections(SvgDocument $document, string $direction): void
    {
        $this->clearManagedDirections($document);

        if ($direction !== 'rtl') {
            return;
        }

        $dirs = $document->xpath()->query('//*[@direction]');
        if ($dirs !== false) {
            foreach (iterator_to_array($dirs) as $el) {
                if (! $el instanceof DOMElement) {
                    continue;
                }
                $name = $el->localName ?: $el->nodeName;
                if ($name === 'text' || $name === 'tspan' || $name === 'textPath') {
                    continue;
                }
                if (! $el->hasAttribute('data-svg-dir-orig')) {
                    $el->setAttribute('data-svg-dir-orig', $el->getAttribute('direction'));
                }
                $el->removeAttribute('direction');
                $el->setAttribute('data-svg-dir-managed', '1');
            }
        }

        $texts = $document->xpath()->query('//*[local-name()="text"]');
        if ($texts !== false) {
            foreach ($texts as $textEl) {
                if (! $textEl instanceof DOMElement) {
                    continue;
                }
                if (! $textEl->hasAttribute('data-svg-dir-orig')) {
                    $textEl->setAttribute(
                        'data-svg-dir-orig',
                        $textEl->hasAttribute('direction') ? $textEl->getAttribute('direction') : ''
                    );
                }
                $script = $this->scripts->detect($textEl->textContent ?? '');
                if ($script === 'rtl') {
                    $textEl->setAttribute('direction', 'rtl');
                } else {
                    $textEl->setAttribute('direction', 'ltr');
                    $textEl->setAttribute('unicode-bidi', 'isolate');
                }
                $textEl->setAttribute('data-svg-dir-managed', '1');
            }
        }

        $fos = $document->xpath()->query('//*[local-name()="foreignObject"]');
        if ($fos !== false) {
            foreach ($fos as $fo) {
                if (! $fo instanceof DOMElement) {
                    continue;
                }
                $fo->setAttribute('direction', 'rtl');
                $fo->setAttribute('data-svg-dir-managed', '1');
                foreach ($fo->childNodes as $child) {
                    if ($child instanceof DOMElement) {
                        $child->setAttribute('dir', 'rtl');
                    }
                }
            }
        }
    }

    private function clearManagedDirections(SvgDocument $document): void
    {
        $list = $document->xpath()->query('//*[@data-svg-dir-managed="1"]');
        if ($list === false) {
            return;
        }

        foreach (iterator_to_array($list) as $el) {
            if (! $el instanceof DOMElement) {
                continue;
            }
            if ($el->hasAttribute('data-svg-dir-orig')) {
                $orig = $el->getAttribute('data-svg-dir-orig');
                if ($orig === '') {
                    $el->removeAttribute('direction');
                } else {
                    $el->setAttribute('direction', $orig);
                }
                $el->removeAttribute('data-svg-dir-orig');
            } else {
                $el->removeAttribute('direction');
            }
            $el->removeAttribute('unicode-bidi');
            $el->removeAttribute('data-svg-dir-managed');
        }
    }

    /** @return array{0:float,1:float} */
    private function viewportX(SvgDocument $document, DOMElement $svg): array
    {
        if ($svg->hasAttribute('viewBox')) {
            $parts = preg_split('/[\s,]+/', trim($svg->getAttribute('viewBox'))) ?: [];
            if (count($parts) >= 4) {
                $minX = $this->lengths->parse($parts[0]) ?? 0.0;
                $w = $this->lengths->parse($parts[2]) ?? 0.0;
                if ($w > 0) {
                    return [$minX, $w];
                }
            }
        }

        if ($svg->hasAttribute('width')) {
            $w = $this->lengths->parse($svg->getAttribute('width'));
            if ($w !== null && $w > 0) {
                return [0.0, $w];
            }
        }

        $max = 0.0;
        foreach ($document->xpath()->query('.//*[@x or @width or @cx or @x2]', $svg) ?: [] as $el) {
            if (! $el instanceof DOMElement) {
                continue;
            }
            foreach (['x', 'cx', 'x2', 'width'] as $attr) {
                $v = $this->lengths->parse($el->getAttribute($attr));
                if ($v !== null) {
                    $max = max($max, $v);
                }
            }
        }

        return [0.0, $max > 0 ? $max : 800.0];
    }
}
