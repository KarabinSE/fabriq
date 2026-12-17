<?php

namespace Karabin\Fabriq\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class SupportReport extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $description,
        public array $diagnostics,
        public array $axiosErrors,
        public string $replyToEmail,
    ) {}

    public function build(): static
    {
        $diagnosticsJson = json_encode(
            $this->diagnostics,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        );
        $axiosErrorsJson = json_encode(
            $this->axiosErrors,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        );

        return $this->replyTo($this->replyToEmail)
            ->subject(config('fabriq.support.subject'))
            ->markdown(config('fabriq.support.mail_view'))
            ->attachData($diagnosticsJson, 'support-diagnostics.json', [
                'mime' => 'application/json',
            ])
            ->attachData($axiosErrorsJson, 'support-axios-errors.json', [
                'mime' => 'application/json',
            ]);
    }
}
