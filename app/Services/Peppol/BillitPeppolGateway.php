<?php

namespace App\Services\Peppol;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * Sends invoices through Billit (Belgian Peppol access point).
 * See https://docs.billit.be/docs/send-ubl-to-peppol-1: the UBL file is
 * posted as a JSON string and checked against the Peppol rules before sending.
 */
class BillitPeppolGateway implements PeppolGateway
{
    public function name(): string
    {
        return 'billit';
    }

    public function send(string $ubl, string $invoiceNumber): string
    {
        try {
            $response = $this->client()->post('/v1/peppol/sendxml', ['XML' => $ubl]);
        } catch (ConnectionException $exception) {
            throw new PeppolFailed('Billit injoignable : '.$exception->getMessage(), previous: $exception);
        }

        if ($response->failed()) {
            $message = $response->json('Description') ?? $response->json('Message') ?? $response->body();

            throw new PeppolFailed('Billit '.$response->status().' : '.(is_string($message) ? $message : json_encode($message)));
        }

        $id = $response->json('InboxItemID') ?? $response->json();

        return is_scalar($id) ? (string) $id : (string) json_encode($id);
    }

    /**
     * Whether a buyer can receive Peppol invoices (e.g. "BE0437299999").
     */
    public function isRegistered(string $vatNumber): bool
    {
        $response = $this->client()->get('/v1/peppol/participantInformation/'.urlencode($vatNumber));

        return $response->successful() && $response->json('Registered') === true;
    }

    private function client(): PendingRequest
    {
        $config = config('rappelo.peppol.billit');

        if (blank($config['api_key']) || blank($config['party_id'])) {
            throw new PeppolFailed('Billit n\'est pas configuré (BILLIT_API_KEY, BILLIT_PARTY_ID).');
        }

        return Http::baseUrl($config['url'])
            ->acceptJson()
            ->timeout(20)
            ->withHeaders([
                $config['api_key_header'] => $config['api_key'],
                $config['party_id_header'] => $config['party_id'],
            ]);
    }
}
