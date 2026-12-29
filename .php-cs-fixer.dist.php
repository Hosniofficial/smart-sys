<?php

declare(strict_types=1);

/**
 * PHP-CS-Fixer configuration (code style only — non-risky rules).
 *
 * Run in check mode (does not modify files):
 *   php-cs-fixer fix --dry-run --diff --config=.php-cs-fixer.dist.php
 *
 * The CI "Lint PHP" step is informational (continue-on-error) so it never blocks
 * existing work; tighten it to a hard gate once the codebase is formatted.
 */

$finder = PhpCsFixer\Finder::create()
    ->in([
        __DIR__ . '/api/v1/src',
        __DIR__ . '/app',
        __DIR__ . '/config',
        __DIR__ . '/database',
        __DIR__ . '/public',
        __DIR__ . '/tests',
    ])
    ->exclude([
        'vendor',
        'node_modules',
    ])
    ->ignoreDotFiles(true)
    ->ignoreVCS(true);

return (new PhpCsFixer\Config())
    ->setPhpBinary('php')
    ->setRiskyAllowed(false)
    ->setRules([
        '@PSR12' => true,
        'array_syntax' => ['syntax' => 'short'],
        'no_unused_imports' => true,
        'no_trailing_comma_in_singleline' => false,
        'single_quote' => true,
        'trim_array_spaces' => true,
        'whitespace_after_comma_in_array' => true,
    ])
    ->setIndent('    ')
    ->setLineEnding("\n")
    ->setFinder($finder);
