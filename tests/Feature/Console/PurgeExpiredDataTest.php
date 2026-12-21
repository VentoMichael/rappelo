<?php

use App\Enums\CompanyStatus;
use App\Models\Call;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\LeadPhoto;
use App\Models\MessageLog;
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

test('an artisan cancelled for more than 30 days loses their client data but keeps their invoices', function () {
    $this->freezeTime();
    $gone = Company::factory()->create(['status' => CompanyStatus::Cancelled, 'cancelled_at' => now()->subDays(31), 'twilio_number' => '+3242000001']);
    $recent = Company::factory()->create(['status' => CompanyStatus::Cancelled, 'cancelled_at' => now()->subDays(10)]);
    Lead::factory()->for($gone)->create();
    $keptLead = Lead::factory()->for($recent)->create();
    MessageLog::factory()->for($gone)->create(['recipient' => '+32470123456', 'body' => 'Bonjour Marie']);
    $invoice = Invoice::factory()->for($gone)->create();

    $this->artisan('rappelo:purge-expired-data')->assertSuccessful();

    expect(Lead::query()->pluck('id')->all())->toBe([$keptLead->id])
        ->and(Customer::query()->where('company_id', $gone->id)->exists())->toBeFalse()
        ->and(MessageLog::query()->where('company_id', $gone->id)->sole()->recipient)->toBe('supprimé')
        ->and($gone->refresh()->twilio_number)->toBeNull()
        ->and($gone->data_purged_at)->not->toBeNull()
        ->and($invoice->fresh())->not->toBeNull();
});
