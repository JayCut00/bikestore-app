<?php

namespace App\Notifications;

use App\Models\Customer;
use App\Models\Ticket;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * A message to the customer about one ticket. SMS only for customers who asked for it; email for
 * everyone with an address, when the notification has a toMail() method.
 */
abstract class TicketNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Ticket $ticket)
    {
        $this->afterCommit();
    }

    /**
     * Keep within 160 characters and without dashes or quotes from outside the SMS alphabet:
     * one such character makes a message cost double.
     */
    abstract public function smsText(): string;

    /**
     * Short name of the occasion, used in the file name.
     */
    abstract public function kind(): string;

    /**
     * Whether the message is still true. Checked right before sending, as it may have waited in the queue.
     */
    abstract protected function isStillRelevant(): bool;

    /**
     * @return list<string>
     */
    public function via(Customer $customer): array
    {
        return array_values(array_filter([SmsFileChannel::class, 'mail'], fn (string $channel): bool => $this->canReach($customer, $channel)));
    }

    public function shouldSend(Customer $customer, string $channel): bool
    {
        return $this->canReach($customer, $channel) && $this->isStillRelevant();
    }

    private function canReach(Customer $customer, string $channel): bool
    {
        return $channel === 'mail'
            ? filled($customer->email) && method_exists($this, 'toMail')
            : $customer->sms_opt_in && $customer->mobileNumber() !== null;
    }

    /**
     * @param  list<string>  $paragraphs
     * @param  list<array{string, string}>  $rows  Label and value, the last one in bold.
     */
    protected function mailMessage(Customer $customer, string $subject, array $paragraphs, array $rows, string $button): MailMessage
    {
        $this->ticket->loadMissing('bike');

        return (new MailMessage)
            ->from(config('shop.email'), config('shop.display_name'))
            ->subject("{$subject} (Ticket {$this->ticket->number})")
            ->view(['mail.ticket', 'mail.ticket-text'], [
                'customerName' => "{$customer->first_name} {$customer->last_name}",
                'heading' => $subject,
                'bikeName' => trim("{$this->ticket->bike->brand} {$this->ticket->bike->model}"),
                'ticketNumber' => $this->ticket->number,
                'paragraphs' => $paragraphs,
                'rows' => $rows,
                'button' => $button,
                'url' => $this->ticket->customerUrl(),
            ]);
    }
}
