<?php

declare(strict_types=1);

namespace AiNostra\Documents\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $document_id
 * @property string $related_document_id
 * @property RelationType $type
 * @property-read Document $document
 * @property-read Document $relatedDocument
 */
final class DocumentRelation extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['type' => RelationType::class];
    }

    /**
     * @return BelongsTo<Document, $this>
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    /**
     * @return BelongsTo<Document, $this>
     */
    public function relatedDocument(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'related_document_id');
    }
}
