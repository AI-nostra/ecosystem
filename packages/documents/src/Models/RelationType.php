<?php

declare(strict_types=1);

namespace AiNostra\Documents\Models;

/**
 * How one document relates to another, read as "document <type> related document".
 */
enum RelationType: string
{
    /** A renewal: the new document replaces the old one. */
    case Replaces = 'replaces';

    /** A duplicate issued for a lost or damaged original. */
    case DuplicateOf = 'duplicate_of';

    /** A certified translation of the related document. */
    case TranslationOf = 'translation_of';

    /** Recognition of a foreign document, e.g. a diploma or driving licence. */
    case Recognizes = 'recognizes';

    /** Issued on the basis of the related document, e.g. an international driving permit. */
    case BasedOn = 'based_on';

    /** An apostille or legalization certifying the related document. */
    case Certifies = 'certifies';
}
