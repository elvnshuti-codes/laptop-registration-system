@extends('layouts.app')

@section('title', 'Rig Checkpoint')

@section('content')
<style>
    .tile {
        display: flex; flex-direction: column; justify-content: space-between;
        width: 100%; min-height: clamp(110px, 20vh, 190px); padding: 1.25rem; border: 0; border-radius: 1rem;
        color: #fff; text-align: left; text-decoration: none;
        box-shadow: 0 .25rem .75rem rgba(0, 0, 0, .12);
    }
    .tile:hover { color: #fff; }
    .tile.bg-warning, .tile.bg-warning:hover { color: #212529; }
    .tile .tile-title { font-size: clamp(1.2rem, 1.6vw, 1.8rem); font-weight: 700; line-height: 1.2; }
    .tile .tile-hint { opacity: .85; }
    .tile .tile-count { font-size: 2.25rem; font-weight: 700; line-height: 1; }
</style>

<div class="mb-3">
    <h3 class="mb-0">Rig checkpoint</h3>
    <div class="text-muted">Gate and Entry in one place &middot; choose what you are doing</div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <a href="{{ route('rig.create') }}" class="tile bg-primary">
            <div>
                <div class="tile-title">Visitor check-in</div>
                <div class="tile-hint">Details and ticket</div>
            </div>
        </a>
    </div>

    <div class="col-6 col-lg-3">
        <a href="{{ route('rig.checkout.index') }}" class="tile bg-danger">
            <div>
                <div class="tile-title">Visitor check-out</div>
                <div class="tile-hint">Hand back items, then exit</div>
            </div>
            <div class="tile-count">{{ $visits->count() }} <span class="fs-6 fw-normal">at the Rig</span></div>
        </a>
    </div>

    @can('manage staff entry')
        <div class="col-6 col-lg-3">
            <a href="{{ route('entry.staff.index') }}" class="tile bg-success">
                <div>
                    <div class="tile-title">Staff check-in</div>
                    <div class="tile-hint">Laptops and gadgets</div>
                </div>
                <div class="tile-count">{{ $staffInside }} <span class="fs-6 fw-normal">inside</span></div>
            </a>
        </div>
        <div class="col-6 col-lg-3">
            <a href="{{ route('entry.staff-out.start') }}" class="tile bg-warning">
                <div>
                    <div class="tile-title">Staff check-out</div>
                    <div class="tile-hint">Scan the staff ticket</div>
                </div>
            </a>
        </div>
    @endcan

    @can('manage vip visitors')
        <div class="col-6 col-lg-3">
            <a href="{{ route('vip.index') }}" class="tile" style="background: #6f42c1;">
                <div>
                    <div class="tile-title">VIP visitors</div>
                    <div class="tile-hint">Register or check out</div>
                </div>
            </a>
        </div>
    @endcan
</div>

<div class="card shadow-sm border-0 mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('rig.checkout.lookup') }}">
            <label for="checkout_code" class="form-label fw-semibold">Check out a visitor</label>
            <div class="input-group input-group-lg">
                <input type="text" id="checkout_code" name="code" class="form-control font-monospace"
                       placeholder="Scan or type the visit code" autocomplete="off">
                <button class="btn btn-danger" type="submit">Find visitor</button>
            </div>
        </form>
    </div>
</div>

@can('manage visitor devices')
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('entry.lookup') }}">
                <label for="code" class="form-label fw-semibold">Register a visitor's devices</label>
                <div class="input-group input-group-lg">
                    <input type="text" id="code" name="code" class="form-control font-monospace"
                           placeholder="Scan or type the visit code" autocomplete="off">
                    <button class="btn btn-success" type="submit">Find visitor</button>
                </div>
            </form>
        </div>
    </div>
@endcan

<div class="card shadow-sm border-0">
    <div class="card-header bg-white fw-semibold">Visitors at the Rig now ({{ $visits->count() }})</div>
    <div class="list-group list-group-flush">
        @forelse ($visits as $visit)
            <div class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <div class="fw-semibold">{{ $visit->name }}</div>
                    <div class="small text-muted">
                        <span class="font-monospace">{{ $visit->visit_code }}</span>
                        &middot; {{ $visit->purpose }}
                        &middot; in {{ \Carbon\Carbon::parse($visit->gate_checked_in_at)->format('H:i') }}
                        &middot; {{ $visit->devices_on_site }} {{ \Illuminate\Support\Str::plural('device', $visit->devices_on_site) }} on site
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('rig.ticket', $visit) }}" class="btn btn-sm btn-outline-primary">Ticket</a>
                    @can('manage visitor devices')
                        <a href="{{ route('entry.visits.show', $visit) }}" class="btn btn-sm btn-outline-success">Devices</a>
                    @endcan
                    @if ($visit->entry_cleared_at)
                        <a href="{{ route('rig.checkout.show', $visit) }}" class="btn btn-sm btn-danger">Check out</a>
                    @else
                        @can('manage visitor devices')
                            <a href="{{ route('entry.visits.checkout', $visit) }}" class="btn btn-sm btn-outline-danger">Release to exit</a>
                        @endcan
                    @endif
                </div>
            </div>
        @empty
            <div class="list-group-item text-muted">No visitor is at the Rig.</div>
        @endforelse
    </div>
</div>
@endsection