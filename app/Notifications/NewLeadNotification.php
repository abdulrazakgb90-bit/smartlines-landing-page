<?php

namespace App\Notifications;

use App\Blocks\BlockContext;
use App\Models\Lead;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells the team a contact request arrived. Sent through the queue. */
class NewLeadNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Lead $lead) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $lead = $this->lead;
        $t = fn (string $key) => __("contact.mail.$key");
        $interest = collect(app(BlockContext::class)->productsAndServices())->firstWhere('value', $lead->interest)['label'] ?? $t('unknown');
        $method = $lead->contact_method ? __('contact.mail.methods.'.$lead->contact_method->value) : $t('unknown');

        return (new MailMessage)
            ->replyTo($lead->email, $lead->name)
            ->subject(__('contact.mail.subject', ['name' => $lead->name]))
            ->line($t('intro'))
            ->line($t('name').': '.$lead->name)
            ->line($t('phone').': '.$lead->phone)
            ->line($t('email').': '.$lead->email)
            ->line($t('company').': '.$lead->company)
            ->line($t('interest').': '.$interest)
            ->line($t('contact_method').': '.$method)
            ->line($t('message').':')
            ->line($lead->message);
    }
}
