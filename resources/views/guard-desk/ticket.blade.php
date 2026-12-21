@extends('layouts.app')

@section('title', 'Check-in ticket')

@section('content')
<style>
    .ticket { width: 80mm; max-width: 100%; margin: 0 auto; background: #fff; border: 1px dashed #adb5bd; padding: 5mm; font-size: 10pt; }
    .ticket .head { display: flex; align-items: center; gap: 3mm; border-bottom: 2px solid #fcd116; padding-bottom: 2mm; margin-bottom: 2mm; }
    .ticket .head img { height: 11mm; }
    .ticket .org { font-weight: 700; color: #084090; line-height: 1.1; }
    .ticket .small-label { font-size: 7.5pt; text-transform: uppercase; letter-spacing: .5px; color: #6c757d; }
    .ticket .code { font-size: 44pt; font-weight: 800; letter-spacing: 6px; text-align: center; font-family: monospace; border: 2px solid #000; border-radius: 3mm; padding: 1mm 0; margin: 3mm 0; }
    .ticket .row-line { display: flex; justify-content: space-between; gap: 3mm; }
    .ticket .police-band { background: #1d3a8a; color: #fff; text-align: center; font-weight: 800; letter-spacing: 4px; padding: 1mm 0; margin: -5mm -5mm 3mm; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    @media print {
        nav, .navbar, .no-print, .alert { display: none !important; }
        body { background: #fff !important; }
        main.container { max-width: none; padding: 0; }
        .ticket { border: 0; width: 72mm; padding: 0; }
        .ticket .police-band { margin: 0 0 2mm; }
    }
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

<div class="ticket">
    @if ($duty->officer->isPolice())
        <div class="police-band">{{ $duty->officer->unit->label ?: 'POLICE' }}</div>
    @endif
    <div class="head">
        <img src="{{ asset('images/unbs-logo.png') }}" alt="UNBS">
        <div>
            <div class="org">UNBS</div>
            <div class="small-label">{{ $duty->officer->isPolice() ? 'Police officer check-in' : 'Security officer check-in' }}</div>
        </div>
    </div>

    <div class="fw-bold fs-6">{{ $duty->officer->display_name }}</div>
    <div class="font-monospace">{{ $duty->officer->guard_number }}@if ($duty->officer->unit) &middot; {{ $duty->officer->unit->name }}@endif</div>

    <div class="row-line mt-2">
        <div><div class="small-label">Deployed</div>{{ $duty->post->label() }}</div>
        <div class="text-end"><div class="small-label">Shift</div>{{ $duty->shift->name }}</div>
    </div>
    <div class="mt-1"><div class="small-label">Clocked in</div>{{ $duty->checked_in_at->format('d M Y, H:i') }}</div>

    <div class="mt-2">
        <div class="small-label">Weapons and tools</div>
        @forelse ($duty->items as $item)
            <div>{{ $item->quantity }} &times; {{ $item->label() }}@if ($item->seal_numbers) <span class="font-monospace">(seal {{ $item->seal_numbers }})</span>@endif @if ($item->note) - {{ $item->note }}@endif</div>
        @empty
            <div>None</div>
        @endforelse
    </div>

    <div class="small-label mt-2 text-center">Clock-out code</div>
    <div class="code">{{ $duty->checkout_code }}</div>
    <div class="text-center" style="font-size:8pt">Keep this ticket. You need this code, and your card, to clock out.</div>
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