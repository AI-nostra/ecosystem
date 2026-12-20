<?php

declare(strict_types=1);

namespace AiNostra\Documents\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Links a document to a subject in a role: holder, spouse, child, mother, father, insured,
 * policyholder, principal, agent. Any Eloquent model can be a subject.
 *
 * @property int $id
 * @property string $document_id
 * @property string $subject_type
 * @property string $subject_id
 * @property string $role
 * @property-read Document $document
 * @property-read Model|null $subject
 */
final class DocumentSubject extends Model
{
    public const string HOLDER = 'holder';

    protected $guarded = [];

    /**
     * @return BelongsTo<Document, $this>
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }
}
