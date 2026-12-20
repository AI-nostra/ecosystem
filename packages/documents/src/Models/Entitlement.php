<?php

declare(strict_types=1);

namespace AiNostra\Documents\Models;

use AiNostra\PartialDate\PartialDate;
use AiNostra\Periods\Concerns\HasValidity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One right granted by a document, with its own validity: a driving licence category, a
 * work-permit scope, a visa entry.
 *
 * @property int $id
 * @property string $document_id
 * @property string $code
 * @property PartialDate|null $valid_from
 * @property PartialDate|null $valid_until
 * @property array<string, mixed>|null $conditions
 * @property EntitlementStatus $status
 * @property-read Document $document
 */
final class Entitlement extends Model
{
    use HasValidity;

    protected $table = 'document_entitlements';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'conditions' => 'array',
            'status' => EntitlementStatus::class,
        ];
    }

    /**
     * @return BelongsTo<Document, $this>
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    /**
     * Usable now: active, its document in force, and definitely within its own validity.
     */
    public function isUsable(): bool
    {
        return $this->status === EntitlementStatus::Active
            && $this->document->isInForce()
            && $this->validity->isDefinitelyActiveOn(PartialDate::fromDate(now()));
    }
}
