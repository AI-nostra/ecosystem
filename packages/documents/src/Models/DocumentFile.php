<?php

declare(strict_types=1);

namespace AiNostra\Documents\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A scan or file of a document. Read its contents through Documents::files()->contents().
 *
 * @property int $id
 * @property string $document_id
 * @property string $disk
 * @property string $path
 * @property string $name
 * @property string|null $mime_type
 * @property int $size
 * @property string $checksum sha256 of the original contents
 * @property bool $encrypted
 * @property-read Document $document
 */
final class DocumentFile extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['encrypted' => 'boolean', 'size' => 'integer'];
    }

    /**
     * @return BelongsTo<Document, $this>
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
}
