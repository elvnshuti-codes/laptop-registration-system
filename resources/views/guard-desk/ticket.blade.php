@extends('layouts.app')

@section('title', 'Check-in ticket')

@section('content')
@include('layouts._thermal')
<style>
    /* Only what is special to this slip: the police band and the big clock-out code. */
    .slip .police-band { background: #000; color: #fff; text-align: center; font-weight: 800; letter-spacing: 3px; padding: 1mm 0; margin: -4mm -4mm 3mm; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .slip .slip-bigcode { font-size: 40pt; font-weight: 800; letter-spacing: 5px; text-align: center; font-family: monospace; border: 2px solid #000; border-radius: 3mm; padding: 1mm 0; margin: 2mm 0; }
    @media print { .slip .police-band { margin: 0 0 2mm; } }
</style>

<div class="no-print text-center mb-3">
    <div class="alert alert-success d-inline-block mb-2">
        {{ $duty->officer->display_name }} is clocked in. Print the ticket and hand it to the officer.
    </div>
    <div class="text-muted small mb-2">The same code was sent by SMS to {{ $duty->phone }} (written to the log until the SMS service is connected).</div>
    <div class="d-flex justify-content-center gap-2">
        <button type="button" class="btn btn-primary btn-lg" onclick="window.print()">Print ticket</button>
        <a href="{{ route('guarddesk.index') }}" class="btn btn-outline-secondary btn-lg">Done</a>
    </div>
</div>

<div class="slip">
    @if ($duty->officer->isPolice())
        <div class="police-band">{{ $duty->officer->unit->label ?: 'POLICE' }}</div>
    @endif
    <div class="slip-head">
        <img src="{{ asset('images/unbs-logo.png') }}" alt="UNBS">
        <div>
            <div class="slip-org">UNBS</div>
            <div class="slip-title">{{ $duty->officer->isPolice() ? 'Police officer check-in' : 'Security officer check-in' }}</div>
        </div>
    </div>

    <div style="font-weight:800; font-size:11pt">{{ $duty->officer->display_name }}</div>
    <div style="font-family:monospace">{{ $duty->officer->guard_number }}@if ($duty->officer->unit) &middot; {{ $duty->officer->unit->name }}@endif</div>

    <div class="slip-row" style="margin-top:2mm">
        <div><div class="slip-label">Deployed</div>{{ $duty->post->label() }}</div>
        <div style="text-align:right"><div class="slip-label">Shift</div>{{ $duty->shift->name }}</div>
    </div>
    <div style="margin-top:1mm"><div class="slip-label">Clocked in</div>{{ $duty->checked_in_at->format('d M Y, H:i') }}</div>

    <div style="margin-top:2mm">
        <div class="slip-label">Weapons and tools</div>
        @forelse ($duty->items as $item)
            <div>{{ $item->quantity }} &times; {{ $item->label() }}@if ($item->seal_numbers) <span style="font-family:monospace">(seal {{ $item->seal_numbers }})</span>@endif @if ($item->note) - {{ $item->note }}@endif</div>
        @empty
            <div>None</div>
        @endforelse
    </div>

    <div class="slip-label text-center" style="margin-top:2mm">Clock-out code</div>
    <div class="slip-bigcode">{{ $duty->checkout_code }}</div>
    <div class="slip-foot" style="margin-top:1mm">Keep this ticket. You need this code, and your card, to clock out.</div>
</div>
@endsection

@section('scripts')
@if (session('ticket_fresh'))
<script>
    // First view after clock-in: open the print dialog straight away.
    window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 400); });
</script>
@endif
@endsection