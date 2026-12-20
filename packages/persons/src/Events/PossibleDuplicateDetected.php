<?php

declare(strict_types=1);

namespace AiNostra\Persons\Events;

use AiNostra\Persons\Models\Person;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Database\Eloquent\Collection;

/**
 * A person was registered although it looks like someone already in the system.
 */
final readonly class PossibleDuplicateDetected implements ShouldDispatchAfterCommit
{
    /**
     * @param  Collection<int, Person>  $matches
     */
    public function __construct(
        public Person $person,
        public Collection $matches,
        public bool $overridden = false,
    ) {}
}
