<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Lead;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * CSV exports of the artisan's own data (GDPR portability).
 */
class ExportController extends Controller
{
    public function customers(): StreamedResponse
    {
        return $this->csv('clients', [__('Nom'), __('Téléphone'), __('E-mail'), __('Adresse'), __('Code postal'), __('Notes'), __('Premier contact')], function ($write): void {
            Customer::query()->orderBy('name')->lazy()->each(fn (Customer $customer) => $write([
                $customer->name, $customer->phone, $customer->email, $customer->address,
                $customer->postcode, $customer->notes, $customer->first_seen_at?->format('Y-m-d H:i'),
            ]));
        });
    }

    public function leads(): StreamedResponse
    {
        return $this->csv('demandes', [__('Date'), __('Client'), __('Téléphone'), __('Intervention'), __('Urgent'), __('Description'), __('Provenance'), __('Statut')], function ($write): void {
            Lead::query()->with(['customer', 'serviceType'])->latest()->lazy()->each(fn (Lead $lead) => $write([
                $lead->created_at->format('Y-m-d H:i'), $lead->customer->name, $lead->customer->phone,
                $lead->title(), $lead->is_urgent ? __('oui') : __('non'), $lead->description,
                $lead->source->label(), $lead->status->label(),
            ]));
        });
    }

    /**
     * @param  list<string>  $headers
     * @param  callable(callable(array<int, mixed>): void): void  $rows
     */
    private function csv(string $name, array $headers, callable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                throw new RuntimeException('Cannot open the output stream.');
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $headers, ';');
            $rows(function (array $row) use ($handle): void {
                fputcsv($handle, $row, ';');
            });
            fclose($handle);
        }, "rappelo-{$name}-".now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
