<?php

namespace App\Notifications;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\MessageConverter;

/**
 * Pretends to be a mail server: every email becomes a web page in dev/mail, with sender, recipient
 * and subject on top. To really send email, set MAIL_MAILER to another mailer.
 */
class MailFileTransport extends AbstractTransport
{
    protected function doSend(SentMessage $message): void
    {
        $email = MessageConverter::toEmail($message->getOriginalMessage());
        $addresses = fn (array $list): string => implode(', ', array_map(fn (Address $address): string => $address->toString(), $list));

        $head = collect([
            'Von' => $addresses($email->getFrom()),
            'An' => $addresses($email->getTo()),
            'Betreff' => $email->getSubject(),
            'Zeit' => now()->format('d.m.Y H:i:s'),
        ])->map(fn (string $value, string $label): string => "<b>{$label}:</b> ".e($value))->implode('<br>');
        $head = "<div style=\"padding:12px 16px;font:15px/1.5 monospace;background:#fff;border-bottom:2px dashed #2b2b2b\">{$head}</div>";

        $html = (string) ($email->getHtmlBody() ?? '<body><pre>'.e($email->getTextBody()).'</pre></body>');
        $fileName = implode('_', [now()->format('Y-m-d_His'), Str::slug($email->getSubject(), language: 'de'), Str::lower(Str::random(4))]);

        Storage::disk('mail')->put("{$fileName}.html", preg_replace_callback('/<body[^>]*>/', fn (array $body): string => $body[0].$head, $html, 1));
    }

    public function __toString(): string
    {
        return 'file';
    }
}
