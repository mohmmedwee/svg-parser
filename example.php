<?php

declare(strict_types=1);

/**
 * Minimal usage example for mohmmedwee/svg-parser.
 *
 * Run: php example.php
 */

require __DIR__ . '/vendor/autoload.php';

use Mohmmedwee\SvgParser\SvgParser;

$xml = <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" width="400" height="200" viewBox="0 0 400 200">
  <rect width="400" height="200" fill="#eff6ff"/>
  <text x="40" y="80" font-size="24" fill="#1e3a8a">Hello world</text>
  <text x="40" y="120" font-size="16" fill="#334155">Welcome to the demo</text>
</svg>
SVG;

$outDir = sys_get_temp_dir();
$translated = $outDir . '/svg-parser-example.ar.svg';
$flipped = $outDir . '/svg-parser-example.ar.rtl.svg';

$svg = SvgParser::fromString($xml);

echo "Extracted texts:\n";
echo json_encode($svg->extractTexts(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n\n";

$svg->translate([
    'Hello world' => 'مرحبا بالعالم',
    'Welcome to the demo' => 'أهلاً بك في العرض',
])->save($translated);

SvgParser::load($translated)
    ->flip('rtl')
    ->save($flipped);

echo "Saved:\n";
echo "  {$translated}\n";
echo "  {$flipped}\n";
