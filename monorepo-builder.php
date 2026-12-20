<?php

declare(strict_types=1);

use Symplify\MonorepoBuilder\Config\MBConfig;

/*
 * Keeps the root composer.json in sync with the packages (autoload, replace, require)
 * and keeps inter-package versions aligned on release.
 *
 *   vendor/bin/monorepo-builder validate   check versions agree across packages
 *   vendor/bin/monorepo-builder merge      rebuild root composer.json from packages
 */
return static function (MBConfig $mbConfig): void {
    $mbConfig->packageDirectories([__DIR__.'/packages']);
    $mbConfig->defaultBranch('main');
};
