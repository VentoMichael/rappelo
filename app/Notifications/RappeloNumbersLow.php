<?php

namespace App\Notifications;

use App\Filament\Resources\RappeloNumbers\RappeloNumberResource;
use App\Notifications\Messages\RappeloMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the admins to buy numbers before new artisans have to wait.
 */
class RappeloNumbersLow extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $available, public int $waiting) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new RappeloMail)
            ->tone($this->available === 0 ? 'danger' : 'warning')
            ->subject($this->available === 0 ? __('Plus aucun numéro Rappelo libre') : __('Bientôt plus de numéros Rappelo libres'))
            ->greeting(__('Bonjour,'))
            ->line(__('Numéros libres : :available. Artisans en attente d\'un numéro : :waiting.', ['available' => $this->available, 'waiting' => $this->waiting]))
            ->line(__('Achetez des numéros chez Twilio, puis ajoutez-les : ils sont attribués tout de suite aux artisans qui attendent.'))
            ->action(__('Ajouter des numéros'), RappeloNumberResource::getUrl(panel: 'admin'));
    }
}
