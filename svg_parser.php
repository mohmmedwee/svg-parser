#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * @deprecated Use vendor/bin/svg-parser after composer install.
 * Kept as a thin wrapper for local demos.
 */

passthru(
    escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/bin/svg-parser') . ' '
    . implode(' ', array_map('escapeshellarg', array_slice($argv, 1))),
    $code
);
exit($code);
