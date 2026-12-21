<x-mail::message>
# Your PMS is almost due

Hello {{ $history->motorcycle->owner->full_name }},

{{ $summary }}

**Motorcycle:** {{ $history->motorcycle->plate_number }} ({{ $history->motorcycle->make }} {{ $history->motorcycle->model }})
**Last {{ $history->service->service_name }}:** {{ $history->service_date->format('M j, Y') }} at {{ number_format($history->mileage_km) }} km

<x-mail::button :url="route('bookings.create')">
Book a slot
</x-mail::button>

Regular PMS keeps your motorcycle safe and avoids bigger repairs.

Dike Garage · MotoCare
</x-mail::message>
