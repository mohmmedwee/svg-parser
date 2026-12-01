<?php

declare(strict_types=1);

namespace Mohmmedwee\SvgParser\Text;

use Mohmmedwee\SvgParser\Dom\SvgDocument;
use Mohmmedwee\SvgParser\Exceptions\InvalidTranslationMapException;

final class TextTranslator
{
    public function __construct(
        private readonly TextExtractor $extractor = new TextExtractor(),
    ) {
    }

    /**
     * Map formats:
     *   { "Source": "Target" }
     *   { "0": "Target", "1": "..." }  // by extract id
     *
     * @param  array<array-key, mixed>  $map
     */
    public function translate(SvgDocument $document, array $map): void
    {
        if ($map === []) {
            throw InvalidTranslationMapException::empty();
        }

        $byId = [];
        $byText = [];

        foreach ($map as $k => $v) {
            if (! is_string($v) && ! is_numeric($v)) {
                continue;
            }
            $v = (string) $v;
            if (is_int($k) || (is_string($k) && ctype_digit($k))) {
                $byId[(int) $k] = $v;
            } else {
                $byText[(string) $k] = $v;
            }
        }

        if ($byId === [] && $byText === []) {
            throw InvalidTranslationMapException::noUsableEntries();
        }

        uksort($byText, static fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));

        if ($byId !== []) {
            $i = 0;
            foreach ($this->extractor->translatableElements($document) as $el) {
                $text = $this->extractor->ownText($el);
                if ($text === '') {
                    continue;
                }
                if (isset($byId[$i])) {
                    $this->extractor->setOwnText($el, $byId[$i], $document);
                }
                $i++;
            }

            return;
        }

        foreach ($this->extractor->textLeafNodes($document) as $leaf) {
            $original = $leaf->nodeValue ?? '';
            if (trim($original) === '') {
                continue;
            }
            foreach ($byText as $from => $to) {
                if ($from !== '' && mb_strpos($original, $from) !== false) {
                    $leaf->nodeValue = str_replace($from, $to, $original);
                    break;
                }
            }
        }
    }
}
