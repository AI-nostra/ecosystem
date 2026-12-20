<?php

declare(strict_types=1);

namespace AiNostra\Persons\Events;

use AiNostra\Lifecycle\Models\EventRecord;
use AiNostra\Persons\Models\Person;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class PersonNameChanged implements ShouldDispatchAfterCommit
{
    public function __construct(
        public Person $person,
        public EventRecord $record,
    ) {}
}
