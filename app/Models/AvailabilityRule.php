<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Database\Factories\AvailabilityRuleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $company_id
 * @property int $weekday ISO weekday, 1 = Monday
 * @property string $start_time
 * @property string $end_time
 */
#[Fillable(['company_id', 'weekday', 'start_time', 'end_time'])]
class AvailabilityRule extends Model
{
    /** @use HasFactory<AvailabilityRuleFactory> */
    use BelongsToCompany, HasFactory;

    public const WEEKDAYS = [1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi', 7 => 'Dimanche'];
}
