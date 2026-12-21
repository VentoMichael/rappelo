<?php

namespace App\Models;

use Database\Factories\LeadPhotoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $lead_id
 * @property string $path
 * @property int $size
 * @property-read Lead $lead
 */
#[Fillable(['lead_id', 'path', 'size'])]
class LeadPhoto extends Model
{
    /** @use HasFactory<LeadPhotoFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Lead, $this>
     */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }
}
