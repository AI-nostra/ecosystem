<?php

declare(strict_types=1);

namespace AiNostra\PersonDocuments\Schemas;

use AiNostra\Documents\Contracts\AttributeSchema;
use AiNostra\PartialDate\Rules\PartialDateRule;
use AiNostra\Persons\NameChangeReason;
use Illuminate\Validation\Rule;

final class NameChangeCertificateAttributes implements AttributeSchema
{
    public function rules(): array
    {
        return [
            'given_name' => ['nullable', 'string', 'max:255', 'required_without:family_name'],
            'family_name' => ['nullable', 'string', 'max:255'],
            'patronymic' => ['nullable', 'string', 'max:255'],
            'reason' => ['nullable', Rule::enum(NameChangeReason::class)],
            'effective_on' => ['nullable', 'string', PartialDateRule::make()],
        ];
    }
}
