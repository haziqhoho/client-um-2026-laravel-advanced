<p>Hello {{ $booking->user->name }},</p>

<p>Your booking for {{ $booking->facility->name }} on {{ $booking->starts_at->format('D j M Y, H:i') }} was cancelled because the facility will be closed.</p>

<p>Reason: {{ $reason }}</p>
