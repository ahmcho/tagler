<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\Php55\Rector\String_\StringClassNameToClassConstantRector;
use Rector\Php74\Rector\Closure\ClosureToArrowFunctionRector;
use Rector\Php81\Rector\Array_\ArrayToFirstClassCallableRector;

return RectorConfig::configure()
    ->withPaths([
        __DIR__.'/app',
        __DIR__.'/bootstrap',
        __DIR__.'/config',
        __DIR__.'/database',
        __DIR__.'/src',
        __DIR__.'/public',
        __DIR__.'/resources',
        __DIR__.'/routes',
        __DIR__.'/tests',
    ])
    ->withSkip([
        __DIR__.'/bootstrap/cache', // auto-generated, gitignored
        // [class, method] pairs here are data consumed by Gate::can(),
        // not callables — FirstClassCallableRector rewrites them into
        // Closures and breaks the array-shape contract.
        __DIR__.'/src/Modules/Auth/Support/AbilityRegistry.php',
        // Ability providers register [class, method] pairs as data; the
        // rule would rewrite them into first-class callables.
        ArrayToFirstClassCallableRector::class => [
            __DIR__.'/src/Modules/*/Providers/*ServiceProvider.php',
        ],
        // The page tree closure calls itself through a by-reference use. An
        // arrow function captures by value, so the recursion would break.
        ClosureToArrowFunctionRector::class => [
            __DIR__.'/src/Modules/Theme/Support/Twig/ThemeTwigExtension.php',
        ],
        // Class names stored in the database are data. A migration must keep
        // the literal string, even if the class moves or is renamed later.
        StringClassNameToClassConstantRector::class => [
            __DIR__.'/src/Modules/*/Database/Migrations/*',
            __DIR__.'/tests/Feature/Auth/RenameModuleNamespaceInActivityLogMigrationTest.php',
        ],
    ])
    ->withPhpSets(php84: true)
    ->withComposerBased(laravel: true)
    ->withTypeCoverageLevel(5)
    ->withDeadCodeLevel(5)
    ->withCodeQualityLevel(5);
