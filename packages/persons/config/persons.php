<?php

declare(strict_types=1);

return [
    /*
     * What happens when a new person looks like someone already registered (same normalized
     * family and given name, birth date, birth country and sex):
     *
     * - "warn": register anyway and dispatch PossibleDuplicateDetected
     * - "reject": throw PossibleDuplicate; pass allowDuplicate: true to override (logged)
     */
    'duplicates' => 'warn',
];
