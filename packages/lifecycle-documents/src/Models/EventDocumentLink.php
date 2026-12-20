<?php

declare(strict_types=1);

namespace AiNostra\LifecycleDocuments\Models;

use AiNostra\Documents\Models\Document;
use AiNostra\Lifecycle\Models\EventRecord;
use AiNostra\LifecycleDocuments\LinkRole;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $event_table
 * @property int $event_id
 * @property string $document_id
 * @property LinkRole $role
 * @property string|null $linked_by
 * @property CarbonImmutable|null $removed_at
 * @property string|null $removed_by
 * @property string|null $removal_reason
 * @property CarbonImmutable $created_at
 * @property-read Document $document
 */
final class EventDocumentLink extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'role' => LinkRole::class,
            'event_id' => 'integer',
            'removed_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<Document, $this>
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function event(): ?EventRecord
    {
        return EventRecord::in($this->event_table)->newQuery()->find($this->event_id);
    }

    public function isActive(): bool
    {
        return $this->removed_at === null;
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('removed_at');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeForEvent(Builder $query, EventRecord $record): void
    {
        $query->where('event_table', $record->getTable())->where('event_id', $record->id);
    }
}
