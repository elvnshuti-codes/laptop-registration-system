@extends('layouts.app')

@section('title', 'Audit log')

@section('content')
<div class="mb-3">
    <h3 class="mb-0">Audit log</h3>
    <div class="text-muted">Sign-ins and changes to access. Entries can be read but never changed.</div>
</div>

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
                <label class="form-label small mb-1">What happened</label>
                <select name="event" class="form-select">
                    <option value="">Everything</option>
                    @foreach ($events as $key => [$label])
                        <option value="{{ $key }}" @selected($f['event'] === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">Search</label>
                <input type="search" name="q" value="{{ $f['q'] }}" class="form-control" placeholder="Name, email or address">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button class="btn btn-primary">Show</button>
                <a href="{{ route('audit.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

@if ($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif

<div class="card shadow-sm border-0">
    <div class="card-header bg-white fw-semibold">Entries ({{ $logs->total() }})</div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>When</th><th>Who</th><th>What happened</th><th>Details</th><th>Address</th></tr>
            </thead>
            <tbody>
                @forelse ($logs as $log)
                    @php [$label, $bad] = $events[$log->event] ?? [$log->event, false]; @endphp
                    <tr>
                        <td class="text-nowrap">{{ $log->created_at->format('d M Y, H:i:s') }}</td>
                        <td>{{ $log->user_name ?: 'Not signed in' }}</td>
                        <td><span class="badge {{ $bad ? 'bg-danger' : 'bg-secondary' }}">{{ $label }}</span></td>
                        <td class="small">{{ $log->description }}</td>
                        <td class="small font-monospace text-muted">{{ $log->ip }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">Nothing recorded in this period.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $logs->links('pagination::bootstrap-5') }}</div>
</div>
@endsection