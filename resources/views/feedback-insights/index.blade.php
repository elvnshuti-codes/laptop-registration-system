@extends('layouts.app')

@section('title', 'Visitor feedback')

@section('content')
@php
    // Colour by score: 4 and above is good, 3 to 4 is middling, below 3 needs attention.
    $tone = fn ($avg) => $avg === null ? 'bg-secondary' : ($avg >= 4 ? 'bg-success' : ($avg >= 3 ? 'bg-warning text-dark' : 'bg-danger'));
    $stars = fn ($avg) => $avg === null ? '-' : number_format($avg, 1);
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div>
        <h1 class="h3 mb-0">Visitor feedback</h1>
        <div class="text-muted small">{{ $f['from']->format('d M Y') }} to {{ $f['to']->format('d M Y') }}</div>
    </div>
    @can('export reports')
        @if ($n > 0)
            <a href="{{ route('feedbackinsights.csv', $csvQuery) }}" class="btn btn-outline-secondary">Download CSV</a>
        @endif
    @endcan
</div>

<form method="GET" action="{{ route('feedbackinsights.index') }}" class="card shadow-sm border-0 mb-4">
    <div class="card-body">
        <div class="row g-2 align-items-end">
            <div class="col-md-3">
                <label for="preset" class="form-label small fw-semibold mb-1">Period</label>
                <select id="preset" name="preset" class="form-select">
                    @foreach ($presets as $key => $label)
                        <option value="{{ $key }}" @selected($f['preset'] === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label for="from" class="form-label small fw-semibold mb-1">From</label>
                <input type="date" id="from" name="from" class="form-control" value="{{ $f['from']->format('Y-m-d') }}">
            </div>
            <div class="col-md-2">
                <label for="to" class="form-label small fw-semibold mb-1">To</label>
                <input type="date" id="to" name="to" class="form-control" value="{{ $f['to']->format('Y-m-d') }}">
            </div>
            <div class="col-md-3">
                <label for="area" class="form-label small fw-semibold mb-1">Area</label>
                <select id="area" name="area" class="form-select">
                    <option value="">All my areas</option>
                    @foreach ($allowedSites as $site)
                        <option value="{{ $site }}" @selected($f['area'] === $site)>{{ $siteLabels[$site] ?? $site }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-grid">
                <button type="submit" class="btn btn-primary">Show</button>
            </div>
        </div>
        <div class="form-text">The From and To dates are used when the period is "Custom dates".</div>
    </div>
</form>

@if ($allowedSites === [])
    <div class="alert alert-warning">You have no area access yet, so there is nothing to show. Ask the Administrator to give you an area on the User access screen.</div>
@else

{{-- Tiles --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card shadow-sm border-0 h-100"><div class="card-body">
            <div class="text-muted small text-uppercase">Answers</div>
            <div class="display-6 fw-bold">{{ $n }}</div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card shadow-sm border-0 h-100"><div class="card-body">
            <div class="text-muted small text-uppercase">Overall score</div>
            <div class="display-6 fw-bold">{{ $stars($averages['overall_rating']) }}<span class="fs-6 text-muted"> / 5</span></div>
            @if ($prevAverage !== null && $averages['overall_rating'] !== null)
                @php $diff = round($averages['overall_rating'] - $prevAverage, 1); @endphp
                <div class="small {{ $diff > 0 ? 'text-success' : ($diff < 0 ? 'text-danger' : 'text-muted') }}">
                    {{ $diff > 0 ? '+' : '' }}{{ number_format($diff, 1) }} on the period before
                </div>
            @endif
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card shadow-sm border-0 h-100"><div class="card-body">
            <div class="text-muted small text-uppercase">Answer rate</div>
            <div class="display-6 fw-bold">{{ $rate === null ? '-' : $rate . '%' }}</div>
            <div class="small text-muted">{{ $checkedOut }} visitors checked out</div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card shadow-sm border-0 h-100"><div class="card-body">
            <div class="text-muted small text-uppercase">Rated 1 or 2</div>
            <div class="display-6 fw-bold {{ $lowCount > 0 ? 'text-danger' : '' }}">{{ $lowCount }}</div>
            <div class="small text-muted">{{ $n ? round($lowCount / $n * 100) . '% of answers' : 'no answers yet' }}</div>
        </div></div>
    </div>
</div>

{{-- What the figures say --}}
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white fw-semibold">What this means</div>
    <ul class="list-group list-group-flush">
        @foreach ($advice as [$level, $text])
            <li class="list-group-item d-flex gap-2">
                <span class="badge {{ $level === 'warn' ? 'bg-danger' : ($level === 'good' ? 'bg-success' : 'bg-secondary') }} align-self-start mt-1">
                    {{ $level === 'warn' ? 'Look at' : ($level === 'good' ? 'Good' : 'Note') }}
                </span>
                <span>{{ $text }}</span>
            </li>
        @endforeach
    </ul>
</div>

@if ($n > 0)
<div class="row g-3 mb-4">
    {{-- Average per question --}}
    <div class="col-lg-6">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white fw-semibold">Average score by question</div>
            <div class="card-body">
                @foreach ($questions as $column => $question)
                    @php $avg = $averages[$column]; @endphp
                    <div class="mb-3">
                        <div class="d-flex justify-content-between small"><span>{{ $question }}</span><strong>{{ $stars($avg) }}</strong></div>
                        <div class="progress" style="height: 1.1rem;">
                            <div class="progress-bar {{ $tone($avg) }}" role="progressbar" style="width: {{ $avg ? $avg / 5 * 100 : 0 }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Overall score spread --}}
    <div class="col-lg-6">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white fw-semibold">How the overall scores are spread</div>
            <div class="card-body">
                @foreach (array_reverse($distribution, true) as $score => $count)
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <div style="width: 7.5rem;" class="small">{{ $score }} &middot; {{ $words[$score] }}</div>
                        <div class="progress flex-fill" style="height: 1.1rem;">
                            <div class="progress-bar {{ $score >= 4 ? 'bg-success' : ($score === 3 ? 'bg-warning' : 'bg-danger') }}" style="width: {{ $n ? $count / $n * 100 : 0 }}%"></div>
                        </div>
                        <div style="width: 2.5rem;" class="small text-end">{{ $count }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

{{-- Trend --}}
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white fw-semibold">Overall score by {{ $trendUnit }}</div>
    <div class="card-body">
        <div class="d-flex align-items-end gap-2" style="height: 170px; overflow-x: auto;">
            @foreach ($trend as $point)
                <div class="d-flex flex-column justify-content-end align-items-center" style="min-width: 3.2rem; height: 100%;">
                    <div class="small fw-semibold">{{ $stars($point['avg']) }}</div>
                    <div class="w-100 rounded-top {{ $tone($point['avg']) }}" style="height: {{ $point['avg'] ? $point['avg'] / 5 * 100 : 1 }}%; opacity: {{ $point['avg'] ? 1 : .25 }};" title="{{ $point['n'] }} answers"></div>
                </div>
            @endforeach
        </div>
        <div class="d-flex gap-2" style="overflow-x: auto;">
            @foreach ($trend as $point)
                <div class="text-center small text-muted" style="min-width: 3.2rem;">{{ $point['label'] }}<br>n={{ $point['n'] }}</div>
            @endforeach
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white fw-semibold">By area</div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Area</th><th class="text-end">Answers</th><th class="text-end">Overall</th></tr></thead>
                    <tbody>
                        @foreach ($bySite as $row)
                            <tr>
                                <td>{{ $row['label'] }}</td>
                                <td class="text-end">{{ $row['n'] }}</td>
                                <td class="text-end"><span class="badge {{ $tone($row['avg']) }}">{{ $stars($row['avg']) }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white fw-semibold">By purpose of visit (lowest first)</div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Purpose</th><th class="text-end">Answers</th><th class="text-end">Overall</th></tr></thead>
                    <tbody>
                        @foreach ($byPurpose as $row)
                            <tr>
                                <td>{{ $row['label'] }}</td>
                                <td class="text-end">{{ $row['n'] }}</td>
                                <td class="text-end"><span class="badge {{ $tone($row['avg']) }}">{{ $stars($row['avg']) }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Low-rated visits --}}
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white fw-semibold">Lowest-rated visits <span class="text-muted fw-normal small">(any point rated 1 or 2; the visit code finds the visit in Visitor records)</span></div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr><th>Date</th><th>Visit</th><th>Area</th><th class="text-center">Service</th><th class="text-center">Courtesy</th><th class="text-center">Waiting</th><th class="text-center">Overall</th><th>Comment</th></tr>
            </thead>
            <tbody>
                @forelse ($lowest as $r)
                    <tr>
                        <td class="small text-nowrap">{{ $r->created_at->format('d M, H:i') }}</td>
                        <td class="small"><span class="font-monospace">{{ $r->visit?->visit_code }}</span><br><span class="text-muted">{{ $r->purpose }}</span></td>
                        <td class="small">{{ $siteLabels[$r->site] ?? $r->site }}</td>
                        @foreach (['service_rating', 'courtesy_rating', 'waiting_rating', 'overall_rating'] as $col)
                            <td class="text-center"><span class="badge {{ $tone($r->$col) }}">{{ $r->$col }}</span></td>
                        @endforeach
                        <td class="small">{{ $r->comment }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted p-4">No visit was rated 1 or 2 in this period.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Latest comments --}}
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white fw-semibold">Latest comments</div>
    <ul class="list-group list-group-flush">
        @forelse ($comments as $r)
            <li class="list-group-item">
                <div class="small text-muted">
                    {{ $r->created_at->format('d M Y, H:i') }} &middot; {{ $siteLabels[$r->site] ?? $r->site }} &middot; {{ $r->purpose }}
                    &middot; overall <span class="badge {{ $tone($r->overall_rating) }}">{{ $r->overall_rating }}</span>
                </div>
                <div>{{ $r->comment }}</div>
            </li>
        @empty
            <li class="list-group-item text-muted">No comments in this period.</li>
        @endforelse
    </ul>
</div>
@endif
@endif
@endsection