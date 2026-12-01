# mohmmedwee/svg-parser

Extract text, translate strings, and horizontally flip SVG layouts for RTL/LTR.

Works **standalone** (Composer) and as a **Laravel** package (auto-discovery).

## Install

### Standalone / any PHP project

```bash
composer require mohmmedwee/svg-parser
```

### From GitHub (until Packagist)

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

### Local path (this repo)

In your Laravel/app `composer.json`:

```json
{
  "repositories": [
    {
      "type": "path",
      "url": "../svg_parser",
      "options": { "symlink": true }
    }
  ],
  "require": {
    "mohmmedwee/svg-parser": "*"
  }
}
```

Then:

```bash
composer update mohmmedwee/svg-parser
```

Laravel **10–12** auto-discovers the service provider and `SvgParser` facade.

Publish config (optional):

```bash
php artisan vendor:publish --tag=svg-parser-config
```

## Usage (PHP)

```php
use Mohmmedwee\SvgParser\SvgParser;

$svg = SvgParser::load(storage_path('app/diagram.svg'));

$texts = $svg->extractTexts();
// [['id'=>0,'path'=>'text < g#header','text'=>'Hello','script'=>'ltr'], ...]

$svg->translate([
        'Hello' => 'مرحبا',
        'World' => 'العالم',
    ])
    ->flip('rtl')
    ->save(storage_path('app/diagram.ar.rtl.svg'));
```

From XML string:

```php
$svg = SvgParser::fromString($xml)->translate($map)->flip('rtl');
echo $svg->toXml();
```

## Usage (Laravel facade)

```php
use SvgParser;

SvgParser::load($path)
    ->translate($map)
    ->flip() // uses config('svg-parser.default_flip_direction')
    ->save($out);
```

Or inject the manager:

```php
use Mohmmedwee\SvgParser\Laravel\SvgParserManager;

public function __construct(private SvgParserManager $svg) {}

public function handle(): void
{
    $this->svg->load($path)->translate($map)->flip('rtl')->save($out);
}
```

## CLI

```bash
vendor/bin/svg-parser extract file.svg
vendor/bin/svg-parser translate file.svg map.json out.svg
vendor/bin/svg-parser flip file.svg rtl out.svg
```

## Example script

```bash
composer install
php example.php
```

## Package layout

```
src/
  SvgParser.php
  Dom/SvgDocument.php
  Text/TextExtractor.php
  Text/TextTranslator.php
  Flip/LayoutFlipper.php
  Support/...
  Laravel/
    SvgParserServiceProvider.php
    SvgParserManager.php
    Facades/SvgParser.php
config/svg-parser.php
bin/svg-parser
example.php
tests/
```


## Requirements

- PHP 8.1+
- ext-dom, ext-libxml, ext-mbstring
