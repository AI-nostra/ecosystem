<?php

declare(strict_types=1);

namespace AiNostra\Documents\Facades;

use AiNostra\Documents\DocumentManager;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \AiNostra\Documents\Types\DocumentTypeRegistry types()
 * @method static \AiNostra\Documents\Contracts\DocumentStorage files()
 * @method static DocumentManager adapter(class-string<\Illuminate\Database\Eloquent\Model> $model, \AiNostra\Documents\Contracts\SubjectAdapter $adapter)
 * @method static string labelFor(\Illuminate\Database\Eloquent\Model $model)
 * @method static \AiNostra\Documents\Models\Document register(string $type, \Illuminate\Database\Eloquent\Model|array<string, \Illuminate\Database\Eloquent\Model|list<\Illuminate\Database\Eloquent\Model>> $subjects, array<string, mixed> $data = [], bool $activate = true)
 * @method static \AiNostra\Documents\Models\DocumentSubject attachSubject(\AiNostra\Documents\Models\Document $document, \Illuminate\Database\Eloquent\Model $subject, string $role = 'holder')
 * @method static int detachSubject(\AiNostra\Documents\Models\Document $document, \Illuminate\Database\Eloquent\Model $subject, ?string $role = null)
 * @method static \AiNostra\Documents\Models\Document activate(\AiNostra\Documents\Models\Document $document)
 * @method static \AiNostra\Documents\Models\Document suspend(\AiNostra\Documents\Models\Document $document, \DateTimeInterface $until, ?string $reason = null)
 * @method static \AiNostra\Documents\Models\Document reinstate(\AiNostra\Documents\Models\Document $document)
 * @method static \AiNostra\Documents\Models\Document revoke(\AiNostra\Documents\Models\Document $document, string $reason)
 * @method static \AiNostra\Documents\Models\Document cancel(\AiNostra\Documents\Models\Document $document, ?string $reason = null)
 * @method static \AiNostra\Documents\Models\Document expire(\AiNostra\Documents\Models\Document $document)
 * @method static \AiNostra\Documents\Models\Document replace(\AiNostra\Documents\Models\Document $document, \AiNostra\Documents\Models\Document $replacement)
 * @method static \AiNostra\Documents\Models\DocumentRelation relate(\AiNostra\Documents\Models\Document $document, \AiNostra\Documents\Models\RelationType $type, \AiNostra\Documents\Models\Document $related)
 * @method static \AiNostra\Documents\Models\Entitlement addEntitlement(\AiNostra\Documents\Models\Document $document, string $code, ?\AiNostra\Periods\Period $validity = null, array<string, mixed> $conditions = [])
 * @method static \AiNostra\Documents\Models\DocumentFile attachFile(\AiNostra\Documents\Models\Document $document, string $contents, string $name, ?string $mimeType = null)
 * @method static \Illuminate\Database\Eloquent\Collection<int, \AiNostra\Documents\Models\Document> documentsOf(\Illuminate\Database\Eloquent\Model $subject, ?string $role = null, bool $inForceOnly = false)
 * @method static \AiNostra\Verification\VerificationStatus|null verificationStatus(\AiNostra\Documents\Models\Document $document)
 * @method static bool isVerified(\AiNostra\Documents\Models\Document $document)
 * @method static int reinstateDue(?\Carbon\CarbonImmutable $today = null)
 * @method static int expireDue(?\Carbon\CarbonImmutable $today = null)
 * @method static int warnExpiring(list<int> $days, ?\Carbon\CarbonImmutable $today = null)
 *
 * @see DocumentManager
 */
final class Documents extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return DocumentManager::class;
    }
}
