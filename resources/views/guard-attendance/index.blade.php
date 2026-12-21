@extends('layouts.app')

@section('title', 'Guard attendance')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h3 class="mb-0">Guard attendance</h3>
        <div class="text-muted">Every officer's duties: date, clock-in, clock-out, shift and time worked</div>
    </div>
    <a href="{{ route('guardreports.attendance.csv', request()->query()) }}" class="btn btn-outline-primary">Download CSV</a>
</div>

@if ($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif

<div class="card shadow-sm border-0 mb-3">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-2">
                <label class="form-label small mb-1">From</label>
                <input type="date" name="from" value="{{ $f['from'] }}" class="form-control">
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">To</label>
                <input type="date" name="to" value="{{ $f['to'] }}" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">Officer</label>
                <select name="guard_id" class="form-select">
                    <option value="">All officers</option>
                    @foreach ($guards as $g)
                        <option value="{{ $g->id }}" @selected($f['guard_id'] == $g->id)>{{ $g->full_name }} ({{ $g->guard_number }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Unit</label>
                <select name="unit_id" class="form-select">
                    <option value="">All units</option>
                    @foreach ($units as $u)
                        <option value="{{ $u->id }}" @selected($f['unit_id'] == $u->id)>{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Shift</label>
                <select name="shift_id" class="form-select">
                    <option value="">All shifts</option>
                    @foreach ($shifts as $s)
                        <option value="{{ $s->id }}" @selected($f['shift_id'] == $s->id)>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button class="btn btn-primary">Show</button>
                <a href="{{ route('guardreports.attendance') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
        <div class="form-text mt-2">Pick a single day (the same date in both boxes) to also see who was absent.</div>
    </div>
</div>

@if ($summary->isNotEmpty())
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white fw-semibold">Totals per officer</div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Officer</th><th>Guard number</th><th class="text-end">Days worked</th><th class="text-end">Total time worked</th></tr></thead>
                <tbody>
                    @foreach ($summary as $s)
                        <tr>
                            <td>{{ $s['name'] }}</td>
                            <td class="font-monospace">{{ $s['number'] }}</td>
                            <td class="text-end">{{ $s['days'] }}</td>
                            <td class="text-end">{{ \App\Models\GuardDuty::hoursLabel($s['minutes']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

<div class="card shadow-sm border-0">
    <div class="card-header bg-white fw-semibold">Duties ({{ $rows->where('status', '!=', 'Absent')->count() }})</div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Officer</th>
                    <th>Shift</th>
                    <th>Deployed</th>
                    <th>Clock in</th>
                    <th>Clock out</th>
                    <th>Time worked</th>
                    <th>Status</th>
                    <th>Not handed back</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $r)
                    <tr class="{{ $r['status'] === 'Absent' ? 'table-light text-muted' : '' }}">
                        <td class="text-nowrap">{{ $r['date']->format('D d M Y') }}</td>
                        <td>
                            <div class="fw-semibold">{{ $r['name'] }}</div>
                            <div class="small font-monospace text-muted">{{ $r['number'] }}@if ($r['unit']) &middot; {{ $r['unit'] }}@endif</div>
                        </td>
                        <td>{{ $r['shift'] }}</td>
                        <td>{{ $r['post'] }}</td>
                        <td>{{ $r['in']?->format('H:i') }}</td>
                        <td>{{ $r['out']?->format('H:i') }}</td>
                        <td class="text-nowrap">{{ $r['minutes'] !== null ? \App\Models\GuardDuty::hoursLabel($r['minutes']) : '' }}</td>
                        <td>
                            @if ($r['status'] === 'Absent')
                                <span class="badge bg-secondary">Absent</span>
                            @elseif ($r['status'] === 'Present')
                                <span class="badge bg-success">Present</span>
                            @else
                                <span class="badge bg-primary">Present, on duty</span>
                            @endif
                        </td>
                        <td class="small text-danger">{{ $r['missing'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center text-muted py-4">No duties in this period.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection