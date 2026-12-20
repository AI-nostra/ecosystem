<?php

declare(strict_types=1);

namespace AiNostra\PersonDocuments\Schemas;

use AiNostra\Documents\Contracts\AttributeSchema;
use AiNostra\PartialDate\Rules\PartialDateRule;

final class DeathCertificateAttributes implements AttributeSchema
{
    public function rules(): array
    {
        return [
            'died_on' => ['nullable', 'string', PartialDateRule::make()->notInFuture()],
            'place_country' => ['nullable', 'string', 'regex:/^[A-Za-z]{2}([A-Za-z]{2})?$/'],
            'place_region' => ['nullable', 'string', 'max:255'],
            'place_city' => ['nullable', 'string', 'max:255'],
        ];
    }
}
