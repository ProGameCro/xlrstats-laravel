<?php

namespace App\Support\Mail;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\MessageConverter;

/**
 * Sends mail through the Brevo (Sendinblue) HTTP API: no SMTP port needed.
 * Uses IPv4, because Brevo's IP allow list rejected the server's IPv6 address.
 */
class BrevoTransport extends AbstractTransport
{
    public function __construct(private string $apiKey)
    {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $email = MessageConverter::toEmail($message->getOriginalMessage());
        $from = $email->getFrom()[0] ?? null;
        $payload = [
            'sender' => ['email' => $from?->getAddress(), 'name' => $from?->getName() ?: null],
            'to' => array_map(fn (Address $a) => array_filter(['email' => $a->getAddress(), 'name' => $a->getName()]), $email->getTo()),
            'subject' => (string) $email->getSubject(),
            'htmlContent' => $email->getHtmlBody() ?: nl2br(e((string) $email->getTextBody())),
        ];
        if ($email->getTextBody()) {
            $payload['textContent'] = $email->getTextBody();
        }
        if ($replyTo = $email->getReplyTo()[0] ?? null) {
            $payload['replyTo'] = array_filter(['email' => $replyTo->getAddress(), 'name' => $replyTo->getName()]);
        }

        $response = Http::withHeaders(['api-key' => $this->apiKey, 'accept' => 'application/json'])
            ->withOptions(['force_ip_resolve' => 'v4'])
            ->timeout(15)
            ->post('https://api.brevo.com/v3/smtp/email', $payload);

        if (! $response->successful()) {
            throw new TransportException('Brevo API error ' . $response->status() . ': ' . mb_substr($response->body(), 0, 300));
        }
    }

    public function __toString(): string
    {
        return 'brevo+api://default';
    }
}
