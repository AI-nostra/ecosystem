<?php

declare(strict_types=1);

/*
 * Root entry point for running every package's tests from the monorepo.
 * Each package keeps its own tests/Pest.php, which also works in its split repository.
 */
foreach (glob(dirname(__DIR__).'/packages/*/tests/Pest.php') ?: [] as $packagePest) {
    require $packagePest;
}
