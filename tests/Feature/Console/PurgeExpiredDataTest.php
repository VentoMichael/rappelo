<?php

use App\Models\Call;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\LeadPhoto;
use Illuminate\Support\Facades\Storage;

test('requests, photos, calls and inactive clients older than the retention period are deleted', function () {
    Storage::fake('local');
    $this->freezeTime();
    $old = now()->subMonths(13);

    $oldLead = Lead::factory()->create(['created_at' => $old]);
    $oldLead->customer->forceFill(['updated_at' => $old])->saveQuietly();
    Storage::disk('local')->put('leads/old.jpg', 'image');
    LeadPhoto::factory()->for($oldLead)->create(['path' => 'leads/old.jpg']);
    $oldCall = Call::factory()->create(['created_at' => $old]);
    $recentLead = Lead::factory()->create();

    $this->artisan('rappelo:purge-expired-data')->assertSuccessful();

    expect(Lead::query()->pluck('id')->all())->toBe([$recentLead->id])
        ->and(Call::query()->find($oldCall->id))->toBeNull()
        ->and(Customer::query()->find($oldLead->customer_id))->toBeNull()
        ->and(Customer::query()->find($recentLead->customer_id))->not->toBeNull();
    Storage::disk('local')->assertMissing('leads/old.jpg');
});
