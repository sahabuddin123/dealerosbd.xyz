<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class SupplierStatementEmail extends Mailable
{
    use Queueable, SerializesModels;

    public $data;

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function build()
    {
        $email = $this->view('emails.plain_html', ['content' => $this->data['email_body']])
            ->subject($this->data['subject']);

        if (! empty($this->data['pdf_data']) && ! empty($this->data['pdf_name'])) {
            $email->attachData($this->data['pdf_data'], $this->data['pdf_name'], [
                'mime' => 'application/pdf',
            ]);
        }

        return $email;
    }
}
