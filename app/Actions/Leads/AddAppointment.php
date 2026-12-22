<?php

namespace App\Actions\Leads;

use App\Enums\CallStatus;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Models\Appointment;
use App\Models\Call;
use App\Models\Company;
use App\Models\Lead;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class AddAppointment
{
    public function __construct(private FindOrCreateCustomer $findOrCreateCustomer, private BookAppointment $bookAppointment) {}

    /**
     * An appointment agreed by phone with someone who did not fill in the form.
     * Their missed calls are settled by it.
     *
     * @param  array{name: string, phone: ?string, email: ?string, address: ?string, postcode: ?string, description: ?string, service_type_id: ?int}  $input
     */
    public function handle(Company $company, array $input, CarbonImmutable $startsAt, ?Call $call = null): Appointment
    {
        return DB::transaction(function () use ($company, $input, $startsAt, $call): Appointment {
            $customer = $this->findOrCreateCustomer->handle($company, $input);

            $lead = Lead::query()->create([
                'company_id' => $company->id,
                'customer_id' => $customer->id,
                'call_id' => $call?->id,
                'service_type_id' => $input['service_type_id'],
                'is_urgent' => false,
                'description' => (string) $input['description'],
                'source' => LeadSource::Phone,
                'status' => LeadStatus::New,
                'opened_at' => now(),
            ]);

            $numbers = array_filter([$customer->phone, $call?->from_number]);

            $company->calls()
                ->whereNull('lead_id')
                ->where(fn ($query) => $query->whereKey($call?->id)->orWhereIn('from_number', $numbers))
                ->update(['lead_id' => $lead->id, 'status' => CallStatus::Converted]);

            return $this->bookAppointment->handle($lead, $startsAt);
        });
    }
}
