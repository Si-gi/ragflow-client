<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\PHPUnit\CodeQuality\Rector\Class_\PreferPHPUnitThisCallRector;

/*
 * Standard configuration for a PHP library.
 *
 * - PHP sets follow the "php" constraint of composer.json (>= 8.1): Rector never
 *   introduces syntax that the lowest supported version cannot run.
 * - No composer-based PHPUnit upgrade set: it would target the installed (newest)
 *   PHPUnit and break the lowest supported one (^10.5).
 * - Coding style is left to PHP-CS-Fixer. PreferPHPUnitThisCallRector is skipped because
 *   the @Symfony ruleset of PHP-CS-Fixer enforces self::assert*() calls.
 */
return RectorConfig::configure()
    ->withPaths([
        __DIR__.'/src',
        __DIR__.'/tests',
    ])
    ->withRootFiles()
    ->withPhpSets()
    ->withPreparedSets(
        deadCode: true,
        codeQuality: true,
        typeDeclarations: true,
        privatization: true,
        phpunitCodeQuality: true,
    )
    ->withAttributesSets(phpunit: true)
    ->withImportNames(importShortClasses: false, removeUnusedImports: true)
    ->withSkip([
        PreferPHPUnitThisCallRector::class,
    ]);
