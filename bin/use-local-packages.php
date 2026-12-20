<?php

declare(strict_types=1);

/*
 * Run inside packages/<name> before `composer update` to install that package on its own
 * while resolving its ai-nostra/* dependencies from the sibling directories, so CI tests a
 * package against unreleased changes of the packages it depends on.
 *
 *   php ../../bin/use-local-packages.php
 *
 * Dependencies are followed transitively (a bridge that requires documents also gets
 * partial-date from its sibling). Each sibling gets a path repository whose version is the
 * lowest version the constraint accepts (e.g. "^0.2" -> "0.2.0").
 */

$packagesDirectory = dirname(getcwd());
$composerFile = getcwd().'/composer.json';
$composer = json_decode((string) file_get_contents($composerFile), true, flags: JSON_THROW_ON_ERROR);

/**
 * @param  array<string, mixed>  $manifest
 * @return array<string, string> ai-nostra package name => constraint
 */
$siblingRequirements = static function (array $manifest, bool $withDev): array {
    $requirements = [];

    foreach ($withDev ? ['require', 'require-dev'] : ['require'] as $section) {
        foreach ($manifest[$section] ?? [] as $name => $constraint) {
            if (str_starts_with($name, 'ai-nostra/')) {
                $requirements[$name] = $constraint;
            }
        }
    }

    return $requirements;
};

$queue = $siblingRequirements($composer, withDev: true);
$versions = [];

while ($queue !== []) {
    $name = array_key_first($queue);
    $constraint = $queue[$name];
    unset($queue[$name]);

    if (isset($versions[$name])) {
        continue;
    }

    $directory = $packagesDirectory.'/'.substr($name, strlen('ai-nostra/'));

    if (! is_file($directory.'/composer.json')) {
        fwrite(STDERR, "No local package for {$name}; it will come from Packagist.\n");

        continue;
    }

    if (preg_match('/(\d+\.\d+(?:\.\d+)?)/', $constraint, $match) !== 1) {
        fwrite(STDERR, "Cannot read a version from \"{$constraint}\" for {$name}.\n");
        exit(1);
    }

    $versions[$name] = substr_count($match[1], '.') === 1 ? $match[1].'.0' : $match[1];

    $sibling = json_decode((string) file_get_contents($directory.'/composer.json'), true, flags: JSON_THROW_ON_ERROR);
    $queue += $siblingRequirements($sibling, withDev: false);
}

$repositories = [];

foreach ($versions as $name => $version) {
    $path = '../'.substr($name, strlen('ai-nostra/'));
    $repositories[] = [
        'type' => 'path',
        'url' => $path,
        'options' => ['symlink' => false, 'versions' => [$name => $version]],
    ];

    echo "{$name} -> {$path} as {$version}\n";
}

$composer['repositories'] = array_merge($repositories, $composer['repositories'] ?? []);

file_put_contents(
    $composerFile,
    json_encode($composer, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n",
);
