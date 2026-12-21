<?php

namespace App\Services\Peppol;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Demo access point: keeps the UBL file in storage and sends nothing.
 */
class LogPeppolGateway implements PeppolGateway
{
    public function name(): string
    {
        return 'log';
    }

    public function send(string $ubl, string $invoiceNumber): string
    {
        $path = 'peppol/'.Str::slug($invoiceNumber).'.xml';
        Storage::disk('local')->put($path, $ubl);
        Log::info('Peppol (log driver): invoice not sent, UBL kept.', ['invoice' => $invoiceNumber, 'path' => $path]);

        return 'log:'.$path;
    }
}
