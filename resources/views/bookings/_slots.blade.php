{{-- Slot picker: radio buttons for each hourly slot with remaining capacity. --}}
<div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
    @foreach ($slots as $s)
        @php($left = $s['capacity'] - $s['booked'])
        <label @class([
            'relative flex cursor-pointer flex-col rounded-lg border p-3 text-center transition has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50 has-[:checked]:ring-2 has-[:checked]:ring-brand-100',
            'border-slate-200 hover:border-brand-500' => $s['available'],
            'cursor-not-allowed border-slate-100 bg-slate-50 opacity-60' => ! $s['available'],
        ])>
            <input type="radio" name="time_slot" value="{{ $s['slot'] }}" class="sr-only" @disabled(! $s['available']) @checked(old('time_slot', $selected ?? null) === $s['slot']) required>
            <span class="font-semibold">{{ \Carbon\Carbon::parse($s['slot'])->format('g:i A') }}</span>
            <span @class(['text-xs', 'text-emerald-700' => $s['available'], 'text-red-600' => ! $s['available']])>
                @if ($s['past']) Passed @elseif (! $s['available']) Full @else {{ $left }} of {{ $s['capacity'] }} open @endif
            </span>
        </label>
    @endforeach
</div>
@error('time_slot')<p class="error">{{ $message }}</p>@enderror
