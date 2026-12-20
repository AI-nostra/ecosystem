<?php

declare(strict_types=1);

namespace AiNostra\Documents\Models;

use AiNostra\Documents\States\DocumentState;
use AiNostra\Documents\Types\DocumentType;
use AiNostra\Documents\Types\DocumentTypeRegistry;
use AiNostra\PartialDate\Casts\AsPartialDate;
use AiNostra\PartialDate\PartialDate;
use AiNostra\Periods\Concerns\HasValidity;
use AiNostra\Verification\Models\Verification;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Spatie\ModelStates\HasStates;

/**
 * A document issued to one or more subjects. Its kind is a DocumentType code, its validity
 * a partial-date period (valid_from … expires_on) and its state a DocumentState.
 *
 * @property string $id
 * @property string $type
 * @property string|null $number
 * @property string|null $issuing_country
 * @property string|null $issuer_type
 * @property string|null $issuer_id
 * @property string|null $issuer_name
 * @property PartialDate|null $issued_on
 * @property PartialDate|null $valid_from
 * @property PartialDate|null $expires_on
 * @property DocumentState $status
 * @property CarbonImmutable|null $suspended_until
 * @property string|null $status_reason
 * @property array<string, mixed>|null $attributes
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 * @property-read Model|null $issuer
 */
final class Document extends Model
{
    use HasStates;
    use HasUuids;
    use HasValidity;

    public const string VALID_FROM = 'valid_from';

    public const string VALID_UNTIL = 'expires_on';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'status' => DocumentState::class,
            'issued_on' => AsPartialDate::withBounds(),
            'suspended_until' => 'immutable_date',
            'attributes' => 'array',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    public function documentType(): DocumentType
    {
        return app(DocumentTypeRegistry::class)->get($this->type);
    }

    public function isInForce(): bool
    {
        return $this->status->isInForce();
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function issuer(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return HasMany<DocumentSubject, $this>
     */
    public function subjects(): HasMany
    {
        return $this->hasMany(DocumentSubject::class);
    }

    /**
     * @return HasMany<Entitlement, $this>
     */
    public function entitlements(): HasMany
    {
        return $this->hasMany(Entitlement::class);
    }

    /**
     * @return HasMany<DocumentFile, $this>
     */
    public function files(): HasMany
    {
        return $this->hasMany(DocumentFile::class);
    }

    /**
     * Relations from this document to others ("this replaces that").
     *
     * @return HasMany<DocumentRelation, $this>
     */
    public function relations(): HasMany
    {
        return $this->hasMany(DocumentRelation::class);
    }

    /**
     * Relations from other documents to this one ("that replaces this").
     *
     * @return HasMany<DocumentRelation, $this>
     */
    public function inverseRelations(): HasMany
    {
        return $this->hasMany(DocumentRelation::class, 'related_document_id');
    }

    /**
     * @return BelongsToMany<Document, $this>
     */
    public function relatedDocuments(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'document_relations', 'document_id', 'related_document_id')
            ->withPivot('type')
            ->withTimestamps();
    }

    /**
     * Verification records of this document, newest first (see the verification package).
     *
     * @return MorphMany<Verification, $this>
     */
    public function verifications(): MorphMany
    {
        return $this->morphMany(Verification::class, 'verifiable')->latest('id');
    }

    /**
     * Subject models in $role (default: all roles), loaded through the morph map.
     *
     * @return list<Model>
     */
    public function subjectModels(?string $role = null): array
    {
        return array_values($this->subjects
            ->when($role !== null, fn ($subjects) => $subjects->where('role', $role))
            ->map(fn (DocumentSubject $subject): ?Model => $subject->subject)
            ->filter()
            ->all());
    }

    /**
     * Documents linked to $subject, optionally only in $role.
     *
     * @param  Builder<self>  $query
     */
    public function scopeOf(Builder $query, Model $subject, ?string $role = null): void
    {
        $query->whereHas('subjects', fn (Builder $q) => $q
            ->where('subject_type', $subject->getMorphClass())
            ->where('subject_id', (string) $subject->getKey())
            ->when($role !== null, fn (Builder $q) => $q->where('role', $role)));
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeOfType(Builder $query, string ...$types): void
    {
        $query->whereIn('type', $types);
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeInForce(Builder $query): void
    {
        $query->where('status', 'active');
    }

    /**
     * In force, with a validity that definitely includes today.
     *
     * @param  Builder<self>  $query
     */
    public function scopeUsable(Builder $query): void
    {
        $query->where('status', 'active')->definitelyValidOn();
    }

    /**
     * Active or suspended documents that definitely ended before $on (default: today).
     *
     * @param  Builder<self>  $query
     */
    public function scopeDueToExpire(Builder $query, ?CarbonImmutable $on = null): void
    {
        $query->whereIn('status', ['active', 'suspended'])
            ->whereNotNull('expires_on_latest')
            ->where('expires_on_latest', '<', ($on ?? CarbonImmutable::today())->toDateString());
    }

    /**
     * Active documents whose last possible day of validity is exactly $on.
     *
     * @param  Builder<self>  $query
     */
    public function scopeExpiringOn(Builder $query, CarbonImmutable $on): void
    {
        $query->where('status', 'active')->where('expires_on_latest', $on->toDateString());
    }
}
