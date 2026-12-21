<?php

namespace App\Services\Peppol;

/**
 * A Peppol access point: receives a UBL invoice and delivers it to the
 * buyer's own access point.
 */
interface PeppolGateway
{
    public function name(): string;

    /**
     * Sends the UBL document and returns the access point's id for it.
     *
     * @throws PeppolFailed
     */
    public function send(string $ubl, string $invoiceNumber): string;
}
