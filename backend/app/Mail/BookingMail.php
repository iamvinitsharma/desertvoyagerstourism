<?php

namespace App\Mail;

use App\Models\Enquiry;
use App\Models\SiteSetting;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Automatic booking emails.
 *  - "received": acknowledgement to the guest when a request arrives
 *  - "team":     copy of a new request to the notification address
 *  - "confirmed": confirmation to the guest when the team marks the booking confirmed
 */
class BookingMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Enquiry $enquiry, public string $type) {}

    public function envelope(): Envelope
    {
        $e = $this->enquiry;
        $what = $e->tour_title ?: 'your request';
        $subject = match ($this->type) {
            'confirmed' => "Booking confirmed: {$what} ({$e->ref})",
            'team' => "New booking request {$e->ref}: {$what}",
            default => $e->kind === 'contact' ? "We received your message ({$e->ref})" : "We received your booking request ({$e->ref})",
        };
        return new Envelope(subject: $subject, replyTo: $this->type === 'team' ? [$e->email] : []);
    }

    public function content(): Content
    {
        $s = SiteSetting::current();
        return new Content(view: 'emails.booking', with: [
            'e' => $this->enquiry, 'type' => $this->type, 'site' => $s,
            'details' => \App\Filament\Resources\Enquiries\EnquiryResource::readableDetails($this->enquiry),
            'note' => $s->booking_note ?: SiteSetting::DEFAULT_BOOKING_NOTE,
            'whatsapp' => 'https://wa.me/' . preg_replace('/\D+/', '', (string) ($s->whatsapp ?: $s->phone)),
        ]);
    }
}
