@extends('layouts.app')

@section('title', 'Guard cards')

@section('content')
<style>
    .card-sheet { display: grid; grid-template-columns: repeat(auto-fill, 85.6mm); gap: 6mm; justify-content: center; }
    .card-wrap { break-inside: avoid; page-break-inside: avoid; }
    .guard-card {
        width: 85.6mm; height: 54mm; border: 1px solid #adb5bd; border-radius: 3mm; background: #fff;
        padding: 3.5mm 4mm; display: flex; flex-direction: column; justify-content: space-between;
        break-inside: avoid; page-break-inside: avoid; overflow: hidden;
    }
    .guard-card .head { display: flex; align-items: center; gap: 2.5mm; border-bottom: 2px solid #fcd116; padding-bottom: 1.5mm; }
    .guard-card .head img { height: 9mm; }
    .guard-card .org { font-weight: 700; font-size: 10pt; line-height: 1.1; color: #084090; }
    .guard-card .role { font-size: 7pt; letter-spacing: .5px; text-transform: uppercase; color: #6c757d; }
    .guard-card { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .guard-card.police { border-color: #1d3a8a; }
    .guard-card .police-band { margin: -3.5mm -4mm 0; height: 5.5mm; line-height: 5.5mm; background: #1d3a8a; color: #fff; font-weight: 700; font-size: 8pt; letter-spacing: 2px; text-align: center; }
    .guard-card .name { font-weight: 700; font-size: 12pt; line-height: 1.15; }
    .guard-card .num { font-family: monospace; font-size: 9pt; color: #495057; }
    .guard-card svg { width: 100%; height: 12mm; }
    .guard-card .foot { font-size: 6pt; color: #6c757d; text-align: center; }
    @media print {
        nav, .navbar, .no-print, .alert { display: none !important; }
        body { background: #fff !important; }
        main.container { max-width: none; padding: 0; }
        .card-sheet { gap: 4mm; }
    }
</style>

<div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <div>
        <h3 class="mb-0">Guard cards ({{ $guards->count() }})</h3>
        <div class="text-muted small">Print on card stock or sticker sheets. The barcode is the officer's secret code: the code below each card is shown on screen only and is not printed.</div>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-primary" onclick="window.print()">Print</button>
        <a href="{{ route('admin.guards.index') }}" class="btn btn-outline-secondary">Back</a>
    </div>
</div>

<div class="card-sheet">
    @forelse ($guards as $guard)
        <div class="card-wrap">
        <div class="guard-card {{ $guard->isPolice() ? 'police' : '' }}">
            @if ($guard->isPolice())
                <div class="police-band">{{ $guard->unit->label ?: 'POLICE' }}</div>
            @endif
            <div class="head">
                <img src="{{ asset('images/unbs-logo.png') }}" alt="UNBS">
                <div>
                    <div class="org">UNBS</div>
                    <div class="role">{{ $guard->isPolice() ? 'Police officer' : 'Security officer' }}@if ($guard->unit) &middot; {{ $guard->unit->name }}@endif</div>
                </div>
            </div>
            <div>
                <div class="name">{{ $guard->display_name }}</div>
                <div class="num">{{ $guard->serial_label ? $guard->serial_label . ' · ' : '' }}{{ $guard->guard_number }}</div>
            </div>
            <svg class="card-barcode" data-code="{{ $guard->card_code }}"></svg>
            <div class="foot">Property of UNBS. If found, return to UNBS security.</div>
        </div>
        <div class="no-print text-center small text-muted mt-1">Secret code (screen only, never printed): <span class="font-monospace user-select-all">{{ $guard->card_code }}</span></div>
        </div>
    @empty
        <div class="alert alert-info">No officers to print.</div>
    @endforelse
</div>
@endsection

@section('scripts')
<script src="{{ asset('js/JsBarcode.all.min.js') }}"></script>
<script>
    document.querySelectorAll('.card-barcode').forEach(function (svg) {
        JsBarcode(svg, svg.dataset.code, { format: 'CODE128', width: 1.6, height: 40, displayValue: false, margin: 0 });
    });
</script>
@endsection