@extends('layouts.app')

@section('title', 'Guard desk')

@section('content')
<div class="mb-3">
    <h3 class="mb-0">Guard desk</h3>
    <div class="text-muted">Scan an officer's card to clock in or clock out</div>
    @if ($scopeNames)
        <div class="mt-1"><span class="badge bg-primary">This desk handles: {{ $scopeNames }}</span></div>
    @endif
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body">
                <form method="POST" action="{{ route('guarddesk.scan') }}" autocomplete="off">
                    @csrf
                    <label class="form-label fw-semibold fs-5">Scan the officer's card</label>
                    <input type="password" name="code" id="scan" class="form-control form-control-lg mb-2" autofocus required
                           autocomplete="off" placeholder="Click here, then scan">
                    <button class="btn btn-primary btn-lg w-100">Continue</button>
                    <div class="form-text mt-2">
                        An officer who is off duty goes to <strong>clock-in</strong>. An officer who is already on duty goes to <strong>clock-out</strong>.
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold">On duty now ({{ $onDuty->count() }})</span>
                <span class="text-muted small">Clocked out today: {{ $finished->count() }}</span>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Officer</th>
                            <th>Deployed</th>
                            <th>Since</th>
                            <th>Weapons and tools</th>
                            @can('manage guard setup')
                                <th></th>
                            @endcan
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($onDuty as $duty)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $duty->officer->display_name }}</div>
                                    <div class="small text-muted font-monospace">{{ $duty->officer->guard_number }}@if ($duty->officer->unit) &middot; {{ $duty->officer->unit->label ?: $duty->officer->unit->name }}@endif</div>
                                </td>
                                <td>
                                    {{ $duty->post->label() }}
                                    <div class="small text-muted">{{ $duty->shift->name }} shift</div>
                                </td>
                                <td class="text-nowrap">
                                    {{ $duty->checked_in_at->format('H:i') }}
                                    @if (! $duty->duty_date->isToday())
                                        <div class="small text-muted">{{ $duty->duty_date->format('d M') }}</div>
                                    @endif
                                </td>
                                <td class="small">
                                    @forelse ($duty->items as $item)
                                        <div>{{ $item->quantity }} &times; {{ $item->label() }}</div>
                                    @empty
                                        <span class="text-muted">None</span>
                                    @endforelse
                                </td>
                                @can('manage guard setup')
                                    <td class="text-end">
                                        <a href="{{ route('guarddesk.ticket', $duty) }}" class="btn btn-sm btn-outline-secondary">Reprint ticket</a>
                                    </td>
                                @endcan
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">Nobody is on duty.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0 mt-3">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Clocked out today ({{ $finished->count() }})</span>
        @can('view guard attendance')
            <a href="{{ route('guardreports.attendance') }}" class="btn btn-sm btn-outline-primary">Attendance report</a>
        @endcan
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Officer</th>
                    <th>Deployed</th>
                    <th>In</th>
                    <th>Out</th>
                    <th>Time worked</th>
                    <th>Weapons and tools</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($finished as $duty)
                    @php $missing = $duty->items->filter(fn ($item) => $item->returned_at === null); @endphp
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $duty->officer->display_name }}</div>
                            <div class="small text-muted font-monospace">{{ $duty->officer->guard_number }}@if ($duty->officer->unit) &middot; {{ $duty->officer->unit->label ?: $duty->officer->unit->name }}@endif</div>
                        </td>
                        <td>
                            {{ $duty->post->label() }}
                            <div class="small text-muted">{{ $duty->shift->name }} shift</div>
                        </td>
                        <td>{{ $duty->checked_in_at->format('H:i') }}</td>
                        <td>{{ $duty->checked_out_at->format('H:i') }}</td>
                        <td class="text-nowrap">{{ \App\Models\GuardDuty::hoursLabel($duty->minutesWorked()) }}</td>
                        <td class="small">
                            @if ($duty->items->isEmpty())
                                <span class="text-muted">None taken</span>
                            @elseif ($missing->isEmpty())
                                <span class="text-success">All handed back</span>
                            @else
                                @foreach ($missing as $item)
                                    <div class="text-danger">Not handed back: {{ $item->quantity }} &times; {{ $item->label() }} ({{ $item->not_returned_reason }})</div>
                                @endforeach
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Nobody has clocked out yet today.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@section('scripts')
<script>
    // Keep the cursor in the scan box so a scan always lands in it.
    var scan = document.getElementById('scan');
    scan.focus();
    document.addEventListener('click', function (e) {
        if (!e.target.closest('a, button, input, select, textarea')) { scan.focus(); }
    });
</script>
@endsection