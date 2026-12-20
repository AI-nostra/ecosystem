<?php

declare(strict_types=1);

namespace AiNostra\PersonDocuments;

use AiNostra\Documents\Contracts\SubjectAdapter;
use AiNostra\Persons\Models\Person;
use AiNostra\Verification\Contracts\VerifiableAdapter;
use Illuminate\Database\Eloquent\Model;

/**
 * Tells documents and verification how to treat a Person, so persons needs no interface
 * from either package.
 */
final class PersonAdapter implements SubjectAdapter, VerifiableAdapter
{
    public function label(Model $subject): string
    {
        if (! $subject instanceof Person) {
            return class_basename($subject).' #'.$subject->getKey();
        }

        return $subject->name()?->full() ?? 'Person '.$subject->id;
    }

    public function aspects(Model $subject): array
    {
        return ['identity', 'name', 'birth', 'address'];
    }
}
