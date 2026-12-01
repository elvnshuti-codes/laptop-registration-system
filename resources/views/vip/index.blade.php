@extends('layouts.app')

@section('title', 'VIP Visitors')

@section('content')
<div class="row justify-content-center">
    <div class="col-xl-10">

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h3 class="mb-0">VIP visitors</h3>
                <div class="text-muted">One registration covers Gate, Entry and Reception. A VIP can be checked out at any checkpoint.</div>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('vip.booking.create') }}" class="btn btn-outline-primary btn-lg">Book a VIP</a>
                <a href="{{ route('vip.create') }}" class="btn btn-primary btn-lg">Register a VIP</a>
            </div>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <form method="GET" action="{{ route('vip.lookup') }}" class="mb-3">
            <div class="input-group">
                <input type="text" name="booking_code" class="form-control font-monospace"
                       placeholder="Booked VIP arriving? Scan or type the booking code (BK-...)" autocomplete="off">
                <button class="btn btn-success" type="submit">VIP arrived</button>
            </div>
        </form>

        <form method="GET" action="{{ route('vip.index') }}" class="mb-4">
            <div class="input-group">
                <input type="text" name="code" class="form-control font-monospace" value="{{ $code }}"
                       placeholder="Scan the VIP ticket to find a VIP" autocomplete="off" autofocus>
                <button class="btn btn-outline-primary" type="submit">Find</button>
                @if ($code !== '')
                    <a href="{{ route('vip.index') }}" class="btn btn-outline-secondary">Clear</a>
                @endif
            </div>
        </form>

        @if ($expected->isNotEmpty())
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white fw-semibold">Expected VIPs ({{ $expected->count() }})</div>
                <div class="list-group list-group-flush">
                    @foreach ($expected as $booking)
                        <div class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div>
                                <div class="fw-semibold">{{ $canSee ? $booking->name . ' (' . $booking->vip_title . ')' : 'VIP booking' }}</div>
                                <div class="small text-muted">
                                    <span class="font-monospace">{{ $booking->booking_code }}</span>
                                    &middot; {{ $booking->expected_date->format('d M Y') }}{{ $booking->expected_time ? ', ' . substr($booking->expected_time, 0, 5) : '' }}
                                    &middot; host: {{ $booking->meeting_with }}
                                </div>
                            </div>
                            <form method="POST" action="{{ route('vip.booking.cancel', $booking->id) }}"
                                  onsubmit="return confirm('Cancel this VIP booking?');">
                                @csrf
                                <button class="btn btn-sm btn-outline-danger" type="submit">Cancel</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white fw-semibold">On site now ({{ $onSite->count() }})</div>
            <div class="list-group list-group-flush">
                @forelse ($onSite as $visit)
                    <div class="list-group-item">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                            <div>
                                @if ($canSee)
                                    <div class="fw-bold fs-5">{{ $visit->name }} <span class="badge text-bg-warning">VIP</span></div>
                                    <div class="text-muted">{{ $visit->vip_title }}</div>
                                @else
                                    <div class="fw-bold fs-5">VIP <span class="badge text-bg-warning">VIP</span></div>
                                @endif
                                <div class="small text-muted font-monospace">{{ $visit->visit_code }}</div>
                                <div class="small mt-1">
                                    Host: {{ $visit->vip_host }}
                                    &middot; {{ $visit->vip_headcount }} {{ Str::plural('person', $visit->vip_headcount) }}
                                    &middot; {{ $sites[$visit->site] ?? $visit->site }}
                                    &middot; arrived {{ \Carbon\Carbon::parse($visit->gate_checked_in_at)->format('d M, H:i') }}
                                </div>
                                <div class="small">
                                    Cars:
                                    @forelse ($visit->vehicles as $vehicle)
                                        <span class="badge text-bg-light border font-monospace">{{ $vehicle->plate }}</span>
                                    @empty
                                        <span class="text-muted">none</span>
                                    @endforelse
                                </div>
                            </div>
                            <div class="d-flex gap-2">
                                <a href="{{ route('vip.ticket', $visit->id) }}" class="btn btn-outline-primary">Ticket</a>
                                <form method="POST" action="{{ route('vip.check-out', $visit->id) }}">
                                    @csrf
                                    <button class="btn btn-danger btn-lg px-4" type="submit">Check out</button>
                                </form>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="list-group-item text-muted">No VIP is on site.</div>
                @endforelse
            </div>
        </div>

        @if ($leftToday->isNotEmpty())
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white fw-semibold">Left today ({{ $leftToday->count() }})</div>
                <div class="list-group list-group-flush">
                    @foreach ($leftToday as $visit)
                        <div class="list-group-item small">
                            {{ $canSee ? $visit->name : 'VIP' }}
                            <span class="font-monospace text-muted">{{ $visit->visit_code }}</span>
                            &middot; {{ \Carbon\Carbon::parse($visit->gate_checked_in_at)->format('H:i') }} to {{ \Carbon\Carbon::parse($visit->gate_checked_out_at)->format('H:i') }}
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>
@endsection