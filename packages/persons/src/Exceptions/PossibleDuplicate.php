<?php

declare(strict_types=1);

namespace AiNostra\Persons\Exceptions;

use AiNostra\Persons\Models\Person;
use Illuminate\Database\Eloquent\Collection;
use RuntimeException;

final class PossibleDuplicate extends RuntimeException
{
    /**
     * @param  Collection<int, Person>  $matches
     */
    public function __construct(
        public readonly Collection $matches,
    ) {
        parent::__construct(sprintf(
            'This person may already be registered (%s). Pass allowDuplicate: true to register anyway.',
            $matches->pluck('id')->implode(', '),
        ));
    }
}
