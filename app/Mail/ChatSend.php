<?php

namespace App\Mail;

use App\Models\Client;
use App\Models\Investment;
use App\Models\Property;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Auth;

class ChatSend extends Mailable
{
    use Queueable, SerializesModels;

    private $request;
    /**
     * @var Client
     */
    private $client;

    private ?Property $property;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct($request, Client $client, Property $property = null)
    {
        $this->request = $request;
        $this->client = $client;
        $this->property = $property;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        // „Odpowiedz” w poczcie biura idzie do klienta (gdy podał prawdziwy e-mail, nie noemail_...@example.com)
        $email = $this->request['email'] ?? null;
        if ($email && !$this->client->is_random_email && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->replyTo($email, $this->request['name'] ?? null);
        }

        return $this->subject('DeveloPro - masz nową wiadomość ze strony: '.$this->request['page'])->view('admin.crm.client.chat.mail-template',
            [
                'request' => $this->request,
                'client' => $this->client,
                'property' => $this->property,
                'investmentName' => $this->investmentName(),
                'signature' => optional(Auth::user())->signature,
            ]);
    }

    /**
     * Nazwa inwestycji: z lokalu, inaczej z `investment_id` formularza (formularz przy inwestycji bez lokalu).
     */
    private function investmentName(): ?string
    {
        if ($this->property?->investment?->name) {
            return $this->property->investment->name;
        }

        $investmentId = $this->request['investment_id'] ?? null;

        return $investmentId ? Investment::find($investmentId)?->name : null;
    }
}
