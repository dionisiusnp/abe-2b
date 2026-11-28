@php
    $effectiveDate = null;
    try {
        $date = config('legal.effective_date');
        $effectiveDate = $date ? \Illuminate\Support\Carbon::parse($date) : null;
    } catch (\Throwable $e) {
        $effectiveDate = null; // Format salah → baris tanggal disembunyikan (Section 12.5).
    }
@endphp

<article class="text-sm text-gray-700 leading-relaxed">
    <h1 class="text-xl font-semibold text-gray-900 mb-2">
        {{ __("legal.{$group}.title") }}
    </h1>

    <p class="text-xs text-gray-500 mb-1">
        {{ __('legal.meta_entity', ['entity' => config('legal.entity_name') ?: config('app.name')]) }}
    </p>
    <p class="text-xs text-gray-500 mb-1">
        {{ __('legal.meta_version', ['version' => $group === 'sla' ? config('legal.sla.version') : config('legal.version')]) }}
    </p>
    @if ($effectiveDate)
        <p class="text-xs text-gray-500 mb-4">
            {{ __('legal.meta_effective', ['date' => $effectiveDate->isoFormat('D MMM YYYY')]) }}
        </p>
    @else
        <div class="mb-4"></div>
    @endif

    <p class="mb-3">{{ __("legal.{$group}.intro") }}</p>

    @foreach (range(1, 4) as $i)
        @if (__("legal.{$group}.c{$i}") !== "legal.{$group}.c{$i}")
            <p class="mb-3">{{ __("legal.{$group}.c{$i}") }}</p>
        @endif
    @endforeach

    @if ($group === 'sla')
        @if (config('legal.sla.uptime_target'))
            <p class="mb-3">{{ __('legal.sla.uptime', ['target' => config('legal.sla.uptime_target')]) }}</p>
        @endif
        <p class="mb-3">
            {{ __('legal.sla.support', [
                'days' => config('legal.sla.support_days'),
                'timezone' => config('legal.sla.support_timezone'),
                'start' => config('legal.sla.support_start'),
                'end' => config('legal.sla.support_end'),
            ]) }}
        </p>
        <p class="mb-3">
            {{ __('legal.sla.response', [
                'critical' => config('legal.sla.response_critical_hours'),
                'high' => config('legal.sla.response_high_hours'),
                'normal' => config('legal.sla.response_normal_hours'),
            ]) }}
        </p>
    @endif

    @if (config('legal.support_email'))
        <p class="mt-4 text-xs text-gray-500">
            {{ __('legal.support_contact', ['email' => config('legal.support_email')]) }}
        </p>
    @endif
</article>
