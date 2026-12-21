<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Contracts\Queue\Factory as Queue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class UserCreatedMail extends Mailable
{
    use SerializesModels;

    public $user;
    public $password;

    public function __construct(User $user, $password)
    {
        $this->user = $user->load('libraries');
        $this->password = $password;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Sua conta no Biblió foi criada!',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.user_created',
        );
    }

    public function queue(Queue $queue)
    {
        throw new \LogicException('Este e-mail contém senha em texto plano e não pode ser enfileirado em banco de dados.');
    }

    public function later($delay, Queue $queue)
    {
        throw new \LogicException('Este e-mail contém senha em texto plano e não pode ser enfileirado em banco de dados.');
    }
}
