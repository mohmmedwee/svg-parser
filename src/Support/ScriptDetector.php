<?php

declare(strict_types=1);

namespace Mohmmedwee\SvgParser\Support;

final class ScriptDetector
{
    public function detect(string $text): string
    {
        $hasRtl = preg_match(
            '/[\x{0590}-\x{05FF}\x{0600}-\x{06FF}\x{0750}-\x{077F}\x{08A0}-\x{08FF}\x{FB50}-\x{FDFF}\x{FE70}-\x{FEFF}]/u',
            $text
        ) === 1;
        $hasLtr = preg_match('/[A-Za-z]/', $text) === 1;

        if ($hasRtl && $hasLtr) {
            return 'mixed';
        }
        if ($hasRtl) {
            return 'rtl';
        }
        if ($hasLtr) {
            return 'ltr';
        }

        return 'neutral';
    }
}
