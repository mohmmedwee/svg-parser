<?php

declare(strict_types=1);

namespace Mohmmedwee\SvgParser\Tests;

use Mohmmedwee\SvgParser\Exceptions\InvalidFlipDirectionException;
use Mohmmedwee\SvgParser\Exceptions\InvalidSvgException;
use Mohmmedwee\SvgParser\Exceptions\InvalidTranslationMapException;
use Mohmmedwee\SvgParser\Exceptions\SvgFileNotFoundException;
use Mohmmedwee\SvgParser\Exceptions\SvgSaveException;
use Mohmmedwee\SvgParser\SvgParser;
use PHPUnit\Framework\TestCase;

final class SvgParserTest extends TestCase
{
    public function test_extract_translate_and_flip_round_trip(): void
    {
        $xml = <<<'SVG'
        <svg xmlns="http://www.w3.org/2000/svg" width="200" height="100" viewBox="0 0 200 100">
          <text x="20" y="40">Hello</text>
          <text x="20" y="70">World</text>
        </svg>
        SVG;

        $svg = SvgParser::fromString($xml);
        $texts = $svg->extractTexts();

        $this->assertSame('Hello', $texts[0]['text']);
        $this->assertSame('World', $texts[1]['text']);

        $out = sys_get_temp_dir() . '/svg-parser-test.svg';
        $svg->translate(['Hello' => 'مرحبا', 'World' => 'العالم'])
            ->flip('rtl')
            ->save($out);

        $flipped = file_get_contents($out);
        $this->assertIsString($flipped);
        $this->assertStringContainsString('مرحبا', $flipped);
        $this->assertStringContainsString('data-svg-flip-root', $flipped);
        $this->assertStringContainsString('data-flip="rtl"', $flipped);

        @unlink($out);
    }

    public function test_load_missing_file_throws(): void
    {
        $this->expectException(SvgFileNotFoundException::class);
        SvgParser::load('/tmp/does-not-exist-' . uniqid('', true) . '.svg');
    }

    public function test_invalid_svg_string_throws(): void
    {
        $this->expectException(InvalidSvgException::class);
        SvgParser::fromString('not-svg');
    }

    public function test_empty_svg_string_throws(): void
    {
        $this->expectException(InvalidSvgException::class);
        SvgParser::fromString('   ');
    }

    public function test_invalid_flip_direction_throws(): void
    {
        $svg = SvgParser::fromString(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"></svg>'
        );

        $this->expectException(InvalidFlipDirectionException::class);
        $svg->flip('sideways');
    }

    public function test_empty_translation_map_throws(): void
    {
        $svg = SvgParser::fromString(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><text>Hi</text></svg>'
        );

        $this->expectException(InvalidTranslationMapException::class);
        $svg->translate([]);
    }

    public function test_empty_save_path_throws(): void
    {
        $svg = SvgParser::fromString(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"></svg>'
        );

        $this->expectException(SvgSaveException::class);
        $svg->save('');
    }
}
