<?php

declare(strict_types=1);

use AiNostra\Documents\Tests\TestCase;

require_once __DIR__.'/Fixtures.php';

pest()->extend(TestCase::class)->in(__DIR__);
