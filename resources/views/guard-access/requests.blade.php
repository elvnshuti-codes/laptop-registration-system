@extends('layouts.app')

@section('title', 'Guard access requests')

@section('content')
@php $labels = \App\Support\GuardAccess::CHECKPOINTS; @endphp
<div class="mb-3">
    <h3 class="mb-0">Guard access requests</h3>
    <div class="text-muted">Guards asking to work at a checkpoint they are not deployed at. An approval lasts until the officer clocks out.</div>
</div>

<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white fw-semibold">Waiting for a decision ({{ $pending->count() }})</div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr><th>Officer</th><th>Deployed at</th><th>Wants</th><th>Reason</th><th>Asked</th><th></th></tr>
            </thead>
            <tbody>
                @forelse ($pending as $r)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $r->duty->officer->full_name }}</div>
                            <div class="small text-muted font-monospace">{{ $r->duty->officer->guard_number }}</div>
                        </td>
                        <td>{{ $r->duty->post->label() }}</td>
                        <td class="fw-semibold">{{ $labels[$r->checkpoint] ?? $r->checkpoint }}</td>
                        <td>{{ $r->reason }}</td>
                        <td class="text-nowrap">{{ $r->created_at->format('d M, H:i') }}</td>
                        <td class="text-end text-nowrap">
                            <form method="POST" action="{{ route('guardaccess.approve', $r) }}" class="d-inline">@csrf<button class="btn btn-sm btn-success">Approve</button></form>
                            <form method="POST" action="{{ route('guardaccess.decline', $r) }}" class="d-inline">@csrf<button class="btn btn-sm btn-outline-danger">Decline</button></form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No requests are waiting.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-header bg-white fw-semibold">Recently decided</div>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead>
                <tr><th>Officer</th><th>Wanted</th><th>Decision</th><th>By</th><th>When</th></tr>
            </thead>
            <tbody>
                @forelse ($recent as $r)
                    <tr>
                        <td>{{ $r->duty->officer->full_name }}</td>
                        <td>{{ $labels[$r->checkpoint] ?? $r->checkpoint }}</td>
                        <td><span class="badge {{ $r->status === 'approved' ? 'bg-success' : 'bg-danger' }}">{{ ucfirst($r->status) }}</span></td>
                        <td>{{ $r->decidedBy?->name }}</td>
                        <td class="text-nowrap">{{ $r->decided_at?->format('d M, H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-3">Nothing decided yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection