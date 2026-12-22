<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Emails a password reset code.
 *
 * Deliberately NOT queued (does not implement ShouldQueue): a queued notification
 * would be serialized, with the plaintext code, into the jobs table.
 * Mail channel only: the team's `notifications` table is not Laravel's
 * database-notification table.
 */
class PasswordResetCode extends Notification
{
    public function __construct(
        #[\SensitiveParameter] private readonly string $code,
        private readonly int $expiresInMinutes,
    ) {
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(config('app.name').' password reset code')
            ->greeting('Hello '.$notifiable->name.',')
            ->line('We received a request to reset your password. Your reset code is:')
            ->line('**'.$this->code.'**')
            ->line("This code expires in {$this->expiresInMinutes} minutes.")
            ->line('If you did not request a password reset, you can ignore this email. Never share this code with anyone.');
    }
}
