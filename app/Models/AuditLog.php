<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

/**
 * Sensitive admin actions: impersonation, suspension, quota changes…
 *
 * @property int $id
 * @property int|null $user_id
 * @property int|null $company_id
 * @property string $action
 * @property array<string, mixed>|null $details
 * @property Carbon $created_at
 */
#[Fillable(['user_id', 'company_id', 'action', 'details', 'created_at'])]
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'details' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @param  array<string, mixed>  $details
     */
    public static function record(string $action, ?Company $company = null, array $details = []): self
    {
        return self::query()->create([
            'user_id' => Auth::id(),
            'company_id' => $company?->id,
            'action' => $action,
            'details' => $details ?: null,
        ]);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
