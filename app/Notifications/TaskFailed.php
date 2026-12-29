<?php

namespace App\Notifications;

use App\Filament\Resources\FailedJobs\FailedJobResource;
use App\Notifications\Messages\RappeloMail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the admins that a message did not leave. Sent at once: the queue
 * itself may be the problem.
 */
class TaskFailed extends Notification
{
    public function __construct(public string $task) {}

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
            ->tone('danger')
            ->subject(__('Une tâche Rappelo a échoué'))
            ->greeting(__('Bonjour,'))
            ->line(__('« :task » n\'a pas abouti, malgré plusieurs essais. Un client ou un artisan attend peut-être un message.', ['task' => $this->task]))
            ->action(__('Voir et relancer'), FailedJobResource::getUrl(panel: 'admin'))
            ->line(__('D\'autres échecs dans l\'heure ne donnent pas de nouvel e-mail.'));
    }
}
