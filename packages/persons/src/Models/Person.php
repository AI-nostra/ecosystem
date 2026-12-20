<?php

declare(strict_types=1);

namespace AiNostra\Persons\Models;

use AiNostra\Lifecycle\Concerns\HasLifecycle;
use AiNostra\PartialDate\AgeRange;
use AiNostra\PartialDate\Casts\AsPartialDate;
use AiNostra\PartialDate\PartialDate;
use AiNostra\Persons\LifeEvents\Born;
use AiNostra\Persons\LifeEvents\NameChanged;
use AiNostra\Persons\PersonName;
use AiNostra\Persons\Place;
use AiNostra\Persons\Sex;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * A person. The row holds current state only; the truth is the person_events history.
 * Change it through the Persons facade, never by saving attributes directly.
 *
 * @property string $id
 * @property string|null $given_name
 * @property string|null $family_name
 * @property string|null $patronymic
 * @property string|null $name_locale
 * @property Sex $sex
 * @property PartialDate|null $birth_date
 * @property string|null $birth_country
 * @property string|null $birth_region
 * @property string|null $birth_city
 * @property bool $is_deceased
 * @property PartialDate|null $died_on
 * @property string|null $duplicate_key
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 */
class Person extends Model
{
    use HasLifecycle;
    use HasUuids;

    protected $table = 'persons';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'sex' => Sex::class,
            'birth_date' => AsPartialDate::withBounds(),
            'died_on' => AsPartialDate::withBounds(),
            'is_deceased' => 'boolean',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /**
     * The current name, or null before the person is registered.
     */
    public function name(): ?PersonName
    {
        if ($this->given_name === null && $this->family_name === null) {
            return null;
        }

        return new PersonName($this->given_name, $this->family_name, $this->patronymic, $this->name_locale);
    }

    public function birthPlace(): ?Place
    {
        return $this->birth_country === null ? null : new Place($this->birth_country, $this->birth_region, $this->birth_city);
    }

    public function isAlive(): bool
    {
        return ! $this->is_deceased;
    }

    /**
     * The name the person definitely had on $on: name changes count once they have
     * definitely happened ("2015" counts from 2016-01-01). Null if the person was
     * definitely not born yet.
     */
    public function nameOn(PartialDate|DateTimeInterface|string $on): ?PersonName
    {
        $on = match (true) {
            $on instanceof PartialDate => $on->earliest(),
            $on instanceof DateTimeInterface => CarbonImmutable::instance($on),
            default => PartialDate::parse($on)->earliest(),
        };

        $history = $this->history();
        $born = $history->latest(Born::class);

        if ($born === null || ($born->occurredOn !== null && $born->occurredOn->isDefinitelyAfter($on))) {
            return null;
        }

        $name = $born->name;

        foreach ($history->ofType(NameChanged::class) as $change) {
            if ($change->occurredOn !== null && ! $change->occurredOn->latest()->isAfter($on)) {
                $name = $change->name;
            }
        }

        return $name;
    }

    /**
     * Age on $on (default: today) as a range, exact when the birth date is complete.
     */
    public function ageOn(PartialDate|DateTimeInterface|null $on = null): ?AgeRange
    {
        return $this->birth_date?->ageOn($on);
    }

    /**
     * @param  Builder<static>  $query
     */
    public function scopeAlive(Builder $query): void
    {
        $query->where('is_deceased', false);
    }

    /**
     * @param  Builder<static>  $query
     */
    public function scopeDeceased(Builder $query): void
    {
        $query->where('is_deceased', true);
    }

    /**
     * @param  Builder<static>  $query
     */
    public function scopeBornIn(Builder $query, string $country): void
    {
        $query->where('birth_country', strtoupper($country));
    }

    /**
     * Born definitely within [$from, $to]: "1990" is between 1990-01-01 and 1990-12-31,
     * but not between 1990-01-01 and 1990-06-30.
     *
     * @param  Builder<static>  $query
     */
    public function scopeBornBetween(Builder $query, PartialDate|DateTimeInterface|string $from, PartialDate|DateTimeInterface|string $to): void
    {
        $query->where('birth_date_earliest', '>=', self::bound($from, earliest: true))
            ->where('birth_date_latest', '<=', self::bound($to, earliest: false));
    }

    private static function bound(PartialDate|DateTimeInterface|string $date, bool $earliest): string
    {
        $date = match (true) {
            $date instanceof PartialDate => $date,
            $date instanceof DateTimeInterface => PartialDate::fromDate($date),
            default => PartialDate::parse($date),
        };

        return ($earliest ? $date->earliest() : $date->latest())->toDateString();
    }
}
