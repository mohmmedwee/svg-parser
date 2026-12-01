# mohmmedwee/svg-parser

Extract text, translate strings, and flip SVG layouts for RTL/LTR.

Laravel package — call it from your app (facade or DI). No CLI.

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

## Usage in Laravel

### Facade

```php
use SvgParser;

$texts = SvgParser::load(storage_path('app/diagram.svg'))->extractTexts();

SvgParser::load(storage_path('app/diagram.svg'))
    ->translate([
        'Hello' => 'مرحبا',
        'World' => 'العالم',
    ])
    ->flip('rtl')
    ->save(storage_path('app/diagram.ar.rtl.svg'));
```

### Dependency injection

```php
use Mohmmedwee\SvgParser\Laravel\SvgParserManager;

class LocalizeSvgAction
{
    public function __construct(private SvgParserManager $svg) {}

    public function handle(string $path, array $map, string $out): void
    {
        $this->svg
            ->load($path)
            ->translate($map)
            ->flip('rtl')
            ->save($out);
    }
}
```

### From XML string

```php
use SvgParser;

$xml = SvgParser::fromString($svgXml)
    ->translate($map)
    ->flip('rtl')
    ->toXml();
```

## API

| Method | Description |
|--------|-------------|
| `load($path)` | Open an SVG file |
| `fromString($xml)` | Open SVG XML |
| `extractTexts()` | List translatable strings |
| `translate($map)` | Replace text (`source => target` or id map) |
| `flip('rtl'\|'ltr')` | Mirror layout (default from config) |
| `save($path)` | Write file |
| `toXml()` | Return XML string |

## Example

```bash
composer install
php example.php
```

## Requirements

- PHP 8.1+
- ext-dom, ext-libxml, ext-mbstring
- Laravel 10–12 (for facade / container)
