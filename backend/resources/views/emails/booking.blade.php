@php
    $money = fn ($n) => 'AED ' . number_format((float) $n, 2);
    $isTeam = $type === 'team';
    $isConfirmed = $type === 'confirmed';
    $rows = array_filter([
        'Reference' => $e->ref,
        'Experience / service' => $e->tour_title,
        'Date' => $e->date ? $e->date->format('l, d F Y') . ($e->time_slot ? ' at ' . $e->time_slot : '') : null,
        'Guests' => $e->guests ?: null,
        'Pickup' => $e->hotel,
        'Pickup time' => $e->pickup_time,
        'Extras' => $e->addons ? implode(', ', $e->addons) : null,
    ] + $details + array_filter([
        'Estimated total' => (float) $e->estimated_total > 0 ? $money($e->estimated_total) : null,
        'Amount paid' => (float) $e->amount_paid > 0 ? $money($e->amount_paid) : null,
        'Amount due' => $e->amount_due ? $money($e->amount_due) . ($e->payment_due_on ? ' by ' . $e->payment_due_on->format('d M Y') : '') : null,
    ]) + ($isTeam ? ['Customer' => "{$e->customer_name} · {$e->phone} · {$e->email}", 'Notes' => $e->notes] : []));
@endphp
<!doctype html>
<html><body style="margin:0;background:#f6f3ee;font-family:Arial,Helvetica,sans-serif;color:#1b2333">
<table width="100%" cellpadding="0" cellspacing="0" style="padding:24px 12px"><tr><td align="center">
<table width="600" cellpadding="0" cellspacing="0" style="max-width:600px;background:#fff;border-radius:14px;overflow:hidden">
  <tr><td style="background:#1b2333;padding:20px 28px;color:#fff;font-size:18px;font-weight:bold">{{ $site->company_name ?: 'Desert Voyagers Tourism' }}</td></tr>
  <tr><td style="padding:28px">
    @if ($isTeam)
      <h1 style="margin:0 0 8px;font-size:20px">New booking request {{ $e->ref }}</h1>
      <p style="margin:0 0 18px;color:#5b6473">Received {{ $e->created_at?->format('d M Y, H:i') }}. Open it in the admin under Booking requests.</p>
    @elseif ($isConfirmed)
      <h1 style="margin:0 0 8px;font-size:20px">Your booking is confirmed</h1>
      <p style="margin:0 0 18px;color:#5b6473">Dear {{ $e->customer_name }}, thank you for choosing us. Your reservation is confirmed. The details are below; please keep your reference handy.</p>
    @elseif ($e->kind === 'contact')
      <h1 style="margin:0 0 8px;font-size:20px">Thank you for your message</h1>
      <p style="margin:0 0 18px;color:#5b6473">Dear {{ $e->customer_name }}, we have received your message and our Abu Dhabi team will reply shortly.</p>
    @else
      <h1 style="margin:0 0 8px;font-size:20px">We have received your booking request</h1>
      <p style="margin:0 0 18px;color:#5b6473">Dear {{ $e->customer_name }}, thank you for your request. This is not yet a confirmed booking. {{ $note }}</p>
    @endif

    <table width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #ebe5dc;border-radius:10px;font-size:14px">
      @foreach ($rows as $label => $value)
        <tr><td style="padding:9px 14px;color:#5b6473;width:40%;border-bottom:1px solid #f1ece4">{{ $label }}</td><td style="padding:9px 14px;font-weight:bold;border-bottom:1px solid #f1ece4">{{ $value }}</td></tr>
      @endforeach
    </table>

    @if (! $isTeam && $e->payment_link)
      <p style="margin:22px 0 0"><a href="{{ $e->payment_link }}" style="background:#e8873a;color:#fff;padding:12px 22px;border-radius:999px;text-decoration:none;font-weight:bold">Pay securely</a></p>
    @endif
    @unless ($isTeam)
      <p style="margin:22px 0 0;color:#5b6473;font-size:14px">Questions? Reply to this email or message us on <a href="{{ $whatsapp }}" style="color:#2f64ae">WhatsApp</a>{{ $site->phone ? ' / call ' . $site->phone : '' }}.</p>
    @endunless
  </td></tr>
  <tr><td style="padding:16px 28px;background:#faf8f5;color:#8a919c;font-size:12px">{{ $site->company_name }} · {{ $site->address }}</td></tr>
</table>
</td></tr></table>
</body></html>
