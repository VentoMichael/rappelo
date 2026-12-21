<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Database\Factories\ServiceTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $company_id
 * @property string $label
 * @property int $duration_minutes
 * @property bool $is_urgent_allowed
 * @property list<string>|null $triage_questions
 * @property bool $active
 */
#[Fillable(['company_id', 'label', 'duration_minutes', 'is_urgent_allowed', 'triage_questions', 'active'])]
class ServiceType extends Model
{
    /** @use HasFactory<ServiceTypeFactory> */
    use BelongsToCompany, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_urgent_allowed' => 'boolean',
            'triage_questions' => 'array',
            'active' => 'boolean',
        ];
    }
}
