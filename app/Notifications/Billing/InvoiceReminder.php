<?php

namespace App\Notifications\Billing;

use App\Models\Invoice;
use App\Notifications\Messages\RappeloMail;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Reminder for an unpaid subscription invoice, sent from the admin.
 */
class InvoiceReminder extends BillingMail
{
    public function __construct(public Invoice $invoice)
    {
        parent::__construct($invoice->company);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $invoice = $this->invoice;

        $mail = (new RappeloMail)
            ->tone('warning')
            ->subject(__('Rappel : facture Rappelo :number à régler', ['number' => $invoice->number ?? '']))
            ->greeting(__('Bonjour,'))
            ->line(__('Sauf erreur de notre part, la facture :number du :date (:amount) n\'est pas encore réglée.', [
                'number' => $invoice->number ?? '',
                'date' => $invoice->issued_at?->translatedFormat('j F Y') ?? '',
                'amount' => $invoice->formattedTotal(),
            ]))
            ->action(__('Régler la facture'), $invoice->hosted_invoice_url ?? route('app.subscription'));

        if (filled($invoice->pdf_url)) {
            $mail->line(__('Télécharger la facture en PDF : :url', ['url' => $invoice->pdf_url]));
        }

        return $mail->line(__('Si vous avez déjà payé, ne tenez pas compte de ce message. Merci !'));
    }
}
