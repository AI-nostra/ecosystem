<?php

declare(strict_types=1);

namespace AiNostra\Documents\Tests\Fixtures;

use AiNostra\Documents\Contracts\AttributeSchema;
use AiNostra\Documents\Contracts\SubjectAdapter;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $name
 */
final class Person extends Model
{
    use HasUuids;

    protected $table = 'people';

    protected $guarded = [];

    public $timestamps = false;
}

/**
 * @property int $id
 * @property string $name
 */
final class Company extends Model
{
    protected $guarded = [];

    public $timestamps = false;
}

final class PassportAttributes implements AttributeSchema
{
    public function rules(): array
    {
        return [
            'mrz' => ['required', 'string', 'size:88'],
            'nationality' => ['required', 'string', 'size:3'],
        ];
    }
}

final class PersonAdapter implements SubjectAdapter
{
    public function label(Model $subject): string
    {
        return (string) $subject->getAttribute('name');
    }
}
