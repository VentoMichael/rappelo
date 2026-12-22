<?php

namespace App\Actions\Leads;

use App\Enums\CallStatus;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Jobs\RemindArtisanOfUrgentLead;
use App\Models\Call;
use App\Models\Company;
use App\Models\Lead;
use App\Notifications\ArtisanNewLead;
use App\Notifications\LeadReceived;
use App\Support\PhotoOptimizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class CreateLead
{
    public function __construct(private PhotoOptimizer $photoOptimizer, private FindOrCreateCustomer $findOrCreateCustomer) {}

    /**
     * @param  array{name: string, phone: ?string, email: ?string, address: ?string, postcode: string, description: string, service_type_id: ?int, is_urgent: bool, triage_answers: array<string, string>}  $input
     * @param  list<UploadedFile>  $photos
     */
    public function handle(Company $company, array $input, LeadSource $source, array $photos = [], ?Call $call = null): Lead
    {
        $lead = DB::transaction(function () use ($company, $input, $source, $photos, $call): Lead {
            $customer = $this->findOrCreateCustomer->handle($company, [...$input, 'locale' => app()->getLocale()]);

            $lead = Lead::query()->create([
                'company_id' => $company->id,
                'customer_id' => $customer->id,
                'call_id' => $call?->id,
                'service_type_id' => $input['service_type_id'],
                'is_urgent' => $input['is_urgent'],
                'description' => $input['description'],
                'triage_answers' => $input['triage_answers'] ?: null,
                'source' => $source,
                'status' => LeadStatus::New,
                'consent_at' => now(),
            ]);

            foreach ($photos as $photo) {
                $lead->photos()->create($this->photoOptimizer->store($photo, "leads/{$company->id}/{$lead->id}"));
            }

            $call?->update(['lead_id' => $lead->id, 'status' => CallStatus::Converted]);

            return $lead;
        });

        $company->notify(new ArtisanNewLead($lead));
        $lead->customer->notify(new LeadReceived($lead));

        if ($lead->is_urgent) {
            RemindArtisanOfUrgentLead::dispatch($lead, 1)
                ->delay(now()->addMinutes(config('rappelo.urgent_reminder_minutes')));
        }

        return $lead;
    }
}
