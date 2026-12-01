<?php

declare(strict_types=1);

namespace Mohmmedwee\SvgParser\Support;

final class LengthParser
{
    public function parse(?string $value): ?float
    {
        if ($value === null) {
            return null;
        }

        $value = trim($value);
        if ($value === '') {
            return null;
        }

        if (! preg_match('/^[+-]?(?:\d+\.?\d*|\.\d+)(?:[eE][+-]?\d+)?/', $value, $m)) {
            return null;
        }

        $n = (float) $m[0];

        if (str_ends_with($value, '%')) {
            return $n;
        }

        if (preg_match('/(px|pt|mm|cm|in|pc)$/i', $value, $u)) {
            return match (strtolower($u[1])) {
                'pt' => $n * (96 / 72),
                'pc' => $n * 16,
                'mm' => $n * (96 / 25.4),
                'cm' => $n * (96 / 2.54),
                'in' => $n * 96,
                default => $n,
            };
        }

        return $n;
    }

    public function format(float $n): string
    {
        $s = rtrim(rtrim(sprintf('%.4f', $n), '0'), '.');

        return $s === '-0' ? '0' : $s;
    }
}
