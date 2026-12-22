<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Lead;
use App\Support\Csv;
use App\Support\PhoneNumber;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * CSV exports of the artisan's own data (GDPR portability).
 */
class ExportController extends Controller
{
    public function customers(): StreamedResponse
    {
        return Csv::download(
            'rappelo-clients',
            [__('Nom'), __('Téléphone'), __('E-mail'), __('Adresse'), __('Code postal'), __('Notes'), __('Premier contact')],
            Customer::query()->orderBy('name')->lazy()->map(fn (Customer $customer): array => [
                $customer->name, $customer->phone === null ? null : PhoneNumber::format($customer->phone), $customer->email, $customer->address,
                $customer->postcode, $customer->notes, $customer->first_seen_at?->format('Y-m-d H:i'),
            ]),
        );
    }

    public function leads(): StreamedResponse
    {
        return Csv::download(
            'rappelo-demandes',
            [__('Date'), __('Client'), __('Contact'), __('Intervention'), __('Urgent'), __('Description'), __('Provenance'), __('Statut')],
            Lead::query()->with(['customer', 'serviceType'])->latest()->lazy()->map(fn (Lead $lead): array => [
                $lead->created_at->format('Y-m-d H:i'), $lead->customer->name, $lead->customer->contact(),
                $lead->title(), $lead->is_urgent ? __('oui') : __('non'), $lead->description,
                $lead->source->label(), $lead->status->label(),
            ]),
        );
    }
}
