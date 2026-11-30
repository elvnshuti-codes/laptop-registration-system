@php
    $vipsNow = \App\Models\VisitorVisit::withoutGlobalScope('hide_vip')
        ->where('visitor_visits.is_vip', true)->whereNull('gate_checked_out_at')
        ->orderByDesc('gate_checked_in_at')->get();
@endphp

@if ($vipsNow->isNotEmpty())
    <div class="alert alert-warning border-warning d-flex flex-wrap align-items-center gap-2 py-2">
        <span class="badge text-bg-warning border">VIP on site ({{ $vipsNow->count() }})</span>
        @foreach ($vipsNow as $vip)
            <span class="small">
                <strong>{{ $vip->name }}</strong> ({{ $vip->vip_title }})
                &middot; host {{ $vip->vip_host }} &middot; {{ $vip->vip_headcount }} people
                &middot; since {{ \Carbon\Carbon::parse($vip->gate_checked_in_at)->format('H:i') }}
            </span>
        @endforeach
    </div>
@endif