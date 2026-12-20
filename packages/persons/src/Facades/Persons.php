<?php

declare(strict_types=1);

namespace AiNostra\Persons\Facades;

use AiNostra\Persons\PersonRegistry;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \AiNostra\Persons\Models\Person register(\AiNostra\Persons\PersonName $name, \AiNostra\Persons\Sex $sex = \AiNostra\Persons\Sex::NotKnown, \AiNostra\PartialDate\PartialDate|\DateTimeInterface|string|null $birthDate = null, ?\AiNostra\Persons\Place $birthPlace = null, list<\AiNostra\Persons\Models\Person|string> $parents = [], bool $allowDuplicate = false, ?string $recordedBy = null)
 * @method static \AiNostra\Lifecycle\Models\EventRecord changeName(\AiNostra\Persons\Models\Person $person, \AiNostra\Persons\PersonName $name, \AiNostra\Persons\NameChangeReason $reason = \AiNostra\Persons\NameChangeReason::Other, \AiNostra\PartialDate\PartialDate|\DateTimeInterface|string|null $on = null, ?string $recordedBy = null)
 * @method static \AiNostra\Lifecycle\Models\EventRecord recordDeath(\AiNostra\Persons\Models\Person $person, \AiNostra\PartialDate\PartialDate|\DateTimeInterface|string|null $on = null, ?\AiNostra\Persons\Place $place = null, ?string $recordedBy = null)
 * @method static \AiNostra\Lifecycle\Models\EventRecord correct(\AiNostra\Persons\Models\Person $person, \AiNostra\Lifecycle\Models\EventRecord|int $original, \AiNostra\Lifecycle\Contracts\LifecycleEvent $corrected, ?string $recordedBy = null)
 * @method static \AiNostra\Lifecycle\Models\EventRecord void(\AiNostra\Persons\Models\Person $person, \AiNostra\Lifecycle\Models\EventRecord|int $original, ?string $reason = null, ?string $recordedBy = null)
 *
 * @see PersonRegistry
 */
final class Persons extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return PersonRegistry::class;
    }
}
