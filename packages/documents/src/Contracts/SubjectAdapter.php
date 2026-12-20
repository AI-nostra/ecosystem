<?php

declare(strict_types=1);

namespace AiNostra\Documents\Contracts;

use Illuminate\Database\Eloquent\Model;

/**
 * Tells documents how to show a subject or issuer model. Registered from outside the model,
 * usually by a bridge package, so the model needs no interface from this package.
 */
interface SubjectAdapter
{
    public function label(Model $subject): string;
}
