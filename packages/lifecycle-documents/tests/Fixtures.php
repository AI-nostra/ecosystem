<?php

declare(strict_types=1);

namespace AiNostra\LifecycleDocuments\Tests\Fixtures;

use AiNostra\Lifecycle\Concerns\HasLifecycle;
use AiNostra\Lifecycle\Contracts\EndsLifecycle;
use AiNostra\Lifecycle\Contracts\LifecycleEvent;
use AiNostra\Lifecycle\Contracts\Projector;
use AiNostra\Lifecycle\Contracts\StartsLifecycle;
use AiNostra\Lifecycle\Event;
use AiNostra\Lifecycle\Models\EventRecord;
use AiNostra\PartialDate\PartialDate;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * A vessel: a domain that is not a person, to show the bridge is generic.
 *
 * @property string $id
 * @property string|null $name
 * @property bool $afloat
 */
final class Vessel extends Model
{
    use HasLifecycle;
    use HasUuids;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['afloat' => 'boolean'];
    }
}

final class Launched extends Event implements StartsLifecycle
{
    public function __construct(
        public readonly string $name,
        ?PartialDate $occurredOn = null,
    ) {
        parent::__construct($occurredOn);
    }

    public static function type(): string
    {
        return 'vessel.launched';
    }
}

final class Scrapped extends Event implements EndsLifecycle
{
    public static function type(): string
    {
        return 'vessel.scrapped';
    }
}

final class VesselProjector implements Projector
{
    public function reset(Model $subject): void
    {
        $subject->fill(['name' => null, 'afloat' => true]);
    }

    public function apply(Model $subject, LifecycleEvent $event, EventRecord $record): void
    {
        match (true) {
            $event instanceof Launched => $subject->setAttribute('name', $event->name),
            $event instanceof Scrapped => $subject->setAttribute('afloat', false),
            default => null,
        };
    }
}
