# mohmmedwee/svg-parser

Extract text, translate strings, and flip SVG layouts for RTL/LTR.

Laravel package — call it from your app (facade or DI). No CLI.

Methods are independent. You can **flip only**, translate only, extract only, or chain them.

## Install

```bash
composer require mohmmedwee/svg-parser
```

From GitHub (until Packagist):

```json
{
  "repositories": [
    {
      "type": "vcs",
      "url": "https://github.com/mohmmedwee/svg-parser"
    }
  ],
  "require": {
    "mohmmedwee/svg-parser": "dev-main"
  }
}
```

Laravel auto-discovers the service provider and `SvgParser` facade.

Optional config:

```bash
php artisan vendor:publish --tag=svg-parser-config
```

## Flip only (RTL / LTR)

Use this when the SVG text is already translated (or you only need layout mirrored).

```php
use SvgParser;

SvgParser::load(storage_path('app/diagram.svg'))
    ->flip('rtl')
    ->save(storage_path('app/diagram.rtl.svg'));
```

Flip back to LTR:

```php
SvgParser::load(storage_path('app/diagram.rtl.svg'))
    ->flip('ltr')
    ->save(storage_path('app/diagram.ltr.svg'));
```

From a string (no file):

```php
$xml = SvgParser::fromString($svgXml)
    ->flip('rtl')
    ->toXml();
```

With dependency injection:

```php
use Mohmmedwee\SvgParser\Laravel\SvgParserManager;

public function __construct(private SvgParserManager $svg) {}

public function mirror(string $path, string $out): void
{
    $this->svg->load($path)->flip('rtl')->save($out);
}
```

`flip()` with no argument uses `config('svg-parser.default_flip_direction')` (default `rtl`).

## Extract texts only

```php
use SvgParser;

$texts = SvgParser::load(storage_path('app/diagram.svg'))->extractTexts();

// [
//   ['id' => 0, 'path' => 'text < g#header', 'text' => 'Hello', 'script' => 'ltr'],
//   ...
// ]
```

## Translate only

```php
use SvgParser;

SvgParser::load(storage_path('app/diagram.svg'))
    ->translate([
        'Hello' => 'مرحبا',
        'World' => 'العالم',
    ])
    ->save(storage_path('app/diagram.ar.svg'));
```

## Translate + flip

```php
use SvgParser;

SvgParser::load(storage_path('app/diagram.svg'))
    ->translate([
        'Hello' => 'مرحبا',
        'World' => 'العالم',
    ])
    ->flip('rtl')
    ->save(storage_path('app/diagram.ar.rtl.svg'));
```

## API

| Method | Description |
|--------|-------------|
| `load($path)` | Open an SVG file |
| `fromString($xml)` | Open SVG XML |
| `extractTexts()` | List translatable strings |
| `translate($map)` | Replace text (`source => target` or id map) |
| `flip('rtl'\|'ltr')` | Mirror layout only (optional; default from config) |
| `save($path)` | Write file |
| `toXml()` | Return XML string |

## Exceptions

All package errors extend `Mohmmedwee\SvgParser\Exceptions\SvgParserException`.

| Exception | When |
|-----------|------|
| `SvgFileNotFoundException` | File missing / not readable |
| `InvalidSvgException` | Empty, invalid XML, or no `<svg>` root |
| `InvalidFlipDirectionException` | Direction not `rtl` or `ltr` |
| `InvalidTranslationMapException` | Empty map or no usable entries |
| `SvgSaveException` | Empty path or write failure |

Laravel example:

```php
use Mohmmedwee\SvgParser\Exceptions\SvgParserException;
use SvgParser;

try {
    SvgParser::load($path)->flip('rtl')->save($out);
} catch (SvgParserException $e) {
    report($e);
    // handle or rethrow
}
```

## Example

```bash
composer install
php example.php
```

## Requirements

- PHP 8.1+
- ext-dom, ext-libxml, ext-mbstring
- Laravel 10–12 (for facade / container)
