<?php

declare(strict_types=1);

/*
 * Run inside packages/<name> before `composer update` to install that package on its own
 * while resolving its ai-nostra/* dependencies from the sibling directories, so CI tests a
 * package against unreleased changes of the packages it depends on.
 *
 *   php ../../bin/use-local-packages.php
 *
 * Each sibling gets a path repository whose version is the lowest version the package's
 * constraint accepts (e.g. "^0.2" -> "0.2.0").
 */

$composerFile = getcwd().'/composer.json';
$composer = json_decode((string) file_get_contents($composerFile), true, flags: JSON_THROW_ON_ERROR);

$repositories = [];

foreach (['require', 'require-dev'] as $section) {
    foreach ($composer[$section] ?? [] as $name => $constraint) {
        if (! str_starts_with($name, 'ai-nostra/')) {
            continue;
        }

        $directory = dirname(getcwd()).'/'.substr($name, strlen('ai-nostra/'));

        if (! is_dir($directory)) {
            fwrite(STDERR, "No local package for {$name}; it will come from Packagist.\n");

            continue;
        }

        if (preg_match('/(\d+\.\d+(?:\.\d+)?)/', $constraint, $match) !== 1) {
            fwrite(STDERR, "Cannot read a version from \"{$constraint}\" for {$name}.\n");
            exit(1);
        }

        $version = substr_count($match[1], '.') === 1 ? $match[1].'.0' : $match[1];

        $repositories[] = [
            'type' => 'path',
            'url' => '../'.basename($directory),
            'options' => ['symlink' => false, 'versions' => [$name => $version]],
        ];

        echo "{$name} -> ../".basename($directory)." as {$version}\n";
    }
}

$composer['repositories'] = array_merge($repositories, $composer['repositories'] ?? []);

file_put_contents(
    $composerFile,
    json_encode($composer, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n",
);
