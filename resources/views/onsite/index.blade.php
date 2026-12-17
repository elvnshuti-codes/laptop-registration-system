@extends('layouts.app')

@section('title', 'Who is on site')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h3 class="mb-0">Who is on site</h3>
        <div class="text-muted">Right now, {{ now()->format('D d M, H:i') }}. This page refreshes every minute.</div>
    </div>
    <a href="{{ route('onsite.index') }}" class="btn btn-outline-primary btn-sm">Refresh</a>
</div>

<div class="row g-3 mb-4">
    @foreach ($areas as $key => $a)
        <div class="col-12 col-md-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body text-center">
                    <div class="text-muted small text-uppercase">{{ $a['label'] }}</div>
                    <div class="display-4 fw-bold">{{ $a['visitors'] }}</div>
                    <div class="text-muted">visitor(s) on site</div>
                    @if ($a['vip'] > 0)
                        <div class="mt-2"><span class="badge text-bg-warning border">VIP {{ $a['vip'] }}</span></div>
                    @endif
                    @if ($a['older'] > 0)
                        <div class="small text-danger mt-2">{{ $a['older'] }} checked in on an earlier day and not checked out</div>
                    @endif
                    @can('view visitor records')
                        <a href="{{ route('records.index', ['status' => 'onsite', 'area' => $key]) }}" class="btn btn-sm btn-outline-primary mt-3">Open the list</a>
                    @endcan
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="row g-3 mb-4">
    @if ($staffEntry !== null)
        <div class="col-6 col-md-3">
            <div class="border rounded bg-white p-3 text-center">
                <div class="fs-2 fw-bold">{{ $staffEntry }}</div>
                <div class="text-muted small">Staff with devices inside (Entry)</div>
            </div>
        </div>
    @endif
    @if ($staffRig !== null)
        <div class="col-6 col-md-3">
            <div class="border rounded bg-white p-3 text-center">
                <div class="fs-2 fw-bold">{{ $staffRig }}</div>
                <div class="text-muted small">Staff with devices inside (Rig)</div>
            </div>
        </div>
    @endif
    @if ($guards !== null)
        <div class="col-6 col-md-3">
            <div class="border rounded bg-white p-3 text-center">
                <div class="fs-2 fw-bold">{{ $guards->count() }}</div>
                <div class="text-muted small">Security officers on duty</div>
            </div>
        </div>
    @endif
</div>

@if ($vips->isNotEmpty())
    <div class="alert alert-warning border-warning mb-4">
        <div class="fw-semibold mb-1">VIPs on site</div>
        @foreach ($vips as $vip)
            <div class="small">
                <strong>{{ $vip->name }}</strong> ({{ $vip->vip_title }})
                &middot; host {{ $vip->vip_host }} &middot; {{ $vip->vip_headcount }} people
                &middot; {{ $labels[$vip->site] ?? $vip->site }}
                &middot; since {{ \Carbon\Carbon::parse($vip->gate_checked_in_at)->format('H:i') }}
            </div>
        @endforeach
    </div>
@endif

<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white fw-semibold">Visitors on site ({{ $list->count() }})</div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>Visitor</th><th>Area</th><th>Purpose</th><th>Checked in</th></tr>
            </thead>
            <tbody>
                @forelse ($list as $v)
                    @php $checkIn = \Carbon\Carbon::parse($v->gate_checked_in_at); @endphp
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $v->name }}</div>
                            <div class="small text-muted font-monospace">{{ $v->visit_code }}</div>
                        </td>
                        <td>{{ $labels[$v->site] ?? $v->site }}</td>
                        <td>{{ $v->purpose }}</td>
                        <td class="text-nowrap {{ $checkIn->isToday() ? '' : 'text-danger' }}">
                            {{ $checkIn->isToday() ? $checkIn->format('H:i') : $checkIn->format('d M, H:i') }}
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-4">Nobody is on site.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if ($guards !== null && $guards->isNotEmpty())
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white fw-semibold">Security officers on duty ({{ $guards->count() }})</div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Officer</th><th>Deployed</th><th>Shift</th><th>Since</th></tr></thead>
                <tbody>
                    @foreach ($guards as $d)
                        <tr>
                            <td>{{ $d->officer->full_name }}</td>
                            <td>{{ $d->post->label() }}</td>
                            <td>{{ $d->shift->name }}</td>
                            <td>{{ $d->checked_in_at->format('H:i') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection

@section('scripts')
<script>
    // Keep the numbers fresh without anyone pressing a button.
    setTimeout(function () { window.location.reload(); }, 60000);
</script>
@endsection