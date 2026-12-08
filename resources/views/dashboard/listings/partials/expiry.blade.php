@if ($listing->status === 'active' && $listing->expires_at)
    @php
        $days = $listing->daysRemaining();
        $urgent = $days !== null && $days <= 5;
    @endphp
    <p class="{{ $class ?? 'text-[11px]' }} {{ $urgent ? 'font-semibold text-orange-600' : 'text-muted' }}">
        {{ $days === null ? 'Expires ' . $listing->expires_at->format('d M Y') : ($days > 1 ? "Expires in {$days} days" : ($days === 1 ? 'Expires tomorrow' : 'Expires today')) }}
    </p>
@endif
