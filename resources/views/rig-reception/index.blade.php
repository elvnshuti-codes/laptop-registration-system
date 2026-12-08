@extends('layouts.app')

@section('title', 'Rig Reception')

@section('content')
@php
    $toServe = $rows->whereIn('stage', ['waiting', 'progress']);
    $served = $rows->where('stage', 'served');
    $stageBadge = fn ($s) => match ($s) {
        'waiting' => ['bg-warning text-dark', 'Waiting'],
        'progress' => ['bg-info text-dark', 'In progress'],
        'none' => ['bg-secondary', 'No reception needed'],
        default => ['bg-success', 'Served'],
    };
    $waitClass = fn ($r) => $r['late'] ? 'bg-danger' : ($r['warn'] ? 'bg-warning text-dark' : 'bg-light text-dark border');
@endphp

<div class="mb-3">
    <h3 class="mb-0">Rig reception</h3>
    <div class="text-muted">Visitors checked in at the Rig gate</div>
</div>

<div class="row g-2 align-items-start mb-3">
<div class="col">
<form method="GET" action="{{ route('rigrec.lookup') }}">
    <div class="input-group input-group-lg">
        <input type="text" name="code" value="{{ old('code') }}"
               class="form-control @error('code') is-invalid @enderror"
               placeholder="Scan the visitor's ticket or type the visit code" autocomplete="off" autofocus required>
        <button type="submit" class="btn btn-primary">Find visitor</button>
        @error('code') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</form>
</div>
<div class="col-auto d-flex gap-2">
    <a href="{{ route('rigrec.bookings.index') }}" class="btn btn-outline-primary btn-lg">Bookings</a>
    <a href="{{ route('rigrec.bookings.create') }}" class="btn btn-warning btn-lg">Pre-book</a>
</div>
</div>

<ul class="nav nav-tabs mb-3 align-items-end" id="rigTabs" role="tablist">
    <li class="nav-item">
        <button class="nav-link active" id="rtab-toserve" data-bs-toggle="tab" data-bs-target="#rpane-toserve" type="button">
            To serve <span class="badge bg-warning text-dark">{{ $toServe->count() }}</span>
        </button>
    </li>
    <li class="nav-item">
        <button class="nav-link" id="rtab-served" data-bs-toggle="tab" data-bs-target="#rpane-served" type="button">
            Served <span class="badge bg-success">{{ $served->count() }}</span>
        </button>
    </li>
    <li class="nav-item">
        <button class="nav-link" id="rtab-all" data-bs-toggle="tab" data-bs-target="#rpane-all" type="button">
            All on site <span class="badge bg-secondary">{{ $rows->count() }}</span>
        </button>
    </li>
    <li class="nav-item ms-auto pb-1">
        <input type="search" id="rec-search" class="form-control form-control-sm" placeholder="Search the lists..." style="min-width: 14rem;">
    </li>
</ul>

<div class="tab-content">

    <div class="tab-pane fade show active" id="rpane-toserve">
        <div class="card shadow-sm border-0"><div class="card-body p-0"><div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Visitor</th><th>Purpose</th><th>Waiting</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @forelse ($toServe as $r)
                        @php $v = $r['visit']; [$cls, $label] = $stageBadge($r['stage']); @endphp
                        <tr class="js-row">
                            <td>
                                <div class="fw-semibold">{{ $v->name }}</div>
                                <div class="text-muted small font-monospace">{{ $v->visit_code }}</div>
                            </td>
                            <td>{{ $v->purpose }}</td>
                            <td><span class="badge {{ $waitClass($r) }}">{{ $r['sameDay'] ? $r['wait'] : 'Since ' . $r['checkIn']->format('d M') }}</span></td>
                            <td>
                                <span class="badge {{ $cls }}">{{ $label }}</span>
                                @if ($r['destination']) <div class="small text-muted">{{ $r['destination'] }}</div> @endif
                            </td>
                            <td class="text-end"><a href="{{ route('rigrec.visits.show', $v) }}" class="btn btn-primary">Serve</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">Nobody is waiting to be served.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div></div></div>
    </div>

    <div class="tab-pane fade" id="rpane-served">
        <div class="card shadow-sm border-0"><div class="card-body p-0"><div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Visitor</th><th>Purpose</th><th>Destination</th><th>Served at</th><th></th></tr></thead>
                <tbody>
                    @forelse ($served as $r)
                        @php $v = $r['visit']; @endphp
                        <tr class="js-row">
                            <td>
                                <div class="fw-semibold">{{ $v->name }}</div>
                                <div class="text-muted small font-monospace">{{ $v->visit_code }}</div>
                            </td>
                            <td>{{ $v->purpose }}</td>
                            <td>{{ $r['destination'] ?: '—' }}</td>
                            <td>{{ $r['servedAt'] ? $r['servedAt']->format('d M, H:i') : '—' }}</td>
                            <td class="text-end"><a href="{{ route('rigrec.visits.show', $v) }}" class="btn btn-sm btn-outline-primary">Open</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">No served visitors on site.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div></div></div>
    </div>

    <div class="tab-pane fade" id="rpane-all">
        <div class="card shadow-sm border-0"><div class="card-body p-0"><div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Visitor</th><th>Purpose</th><th>Checked in</th><th>Stage</th><th></th></tr></thead>
                <tbody>
                    @forelse ($rows as $r)
                        @php $v = $r['visit']; [$cls, $label] = $stageBadge($r['stage']); @endphp
                        <tr class="js-row">
                            <td>
                                <div class="fw-semibold">{{ $v->name }}</div>
                                <div class="text-muted small font-monospace">{{ $v->visit_code }}</div>
                            </td>
                            <td>{{ $v->purpose }}</td>
                            <td>{{ $r['checkIn']->format('d M, H:i') }}</td>
                            <td><span class="badge {{ $cls }}">{{ $label }}</span></td>
                            <td class="text-end">
                                @if ($r['stage'] !== 'none')
                                    <a href="{{ route('rigrec.visits.show', $v) }}" class="btn btn-sm btn-outline-primary">Open</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">No visitors are currently at the Rig.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div></div></div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    $(function () {
        $('#rec-search').on('input', function () {
            const text = this.value.toLowerCase();
            $('.js-row').each(function () {
                $(this).toggle($(this).text().toLowerCase().includes(text));
            });
        });

        try {
            const saved = localStorage.getItem('rigRecTab');
            if (saved && document.querySelector(saved)) {
                bootstrap.Tab.getOrCreateInstance(document.querySelector(saved)).show();
            }
        } catch (e) {}

        document.querySelectorAll('#rigTabs button[data-bs-toggle="tab"]').forEach(function (btn) {
            btn.addEventListener('shown.bs.tab', function () {
                try { localStorage.setItem('rigRecTab', '#' + btn.id); } catch (e) {}
            });
        });
    });
</script>
@endsection