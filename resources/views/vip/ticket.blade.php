@extends('layouts.app')

@section('title', 'VIP Ticket')

@section('content')
@include('layouts._thermal')

<div class="no-print text-center mb-3">
    <div class="d-flex gap-2 justify-content-center flex-wrap">
        <button type="button" class="btn btn-primary btn-lg" onclick="window.print()">Print ticket</button>
        <a href="{{ route('vip.index') }}" class="btn btn-outline-secondary btn-lg">Back to VIP visitors</a>
    </div>
    <div class="text-muted small mt-2">Prints on the 80 mm roll: receipt printer, paper 80 mm, margins None, headers and footers off.</div>
</div>

<div class="slip">
    <div class="slip-head">
        <img src="{{ asset('images/unbs-logo.png') }}" alt="UNBS">
        <div>
            <div class="slip-org">UNBS</div>
            <div class="slip-title">VIP visitor ticket</div>
        </div>
    </div>

    <div class="text-center">
        @if ($canSee)
            <div style="font-size:15pt; font-weight:800; line-height:1.15">{{ $visit->name }}</div>
            <div style="font-size:9pt">{{ $visit->vip_title }}</div>
        @else
            <div style="font-size:18pt; font-weight:800">VIP</div>
        @endif
    </div>

    <svg id="vip-code" class="slip-barcode" style="margin-top:3mm"></svg>
    <div class="slip-code" style="font-size:13pt">{{ $visit->visit_code }}</div>

    <div class="slip-row"><span>Host</span><span class="v">{{ $visit->vip_host }}</span></div>
    <div class="slip-row"><span>People</span><span class="v">{{ $visit->vip_headcount }}</span></div>
    <div class="slip-row">
        <span>Cars</span>
        <span class="v">
            @forelse ($visit->vehicles as $vehicle)
                <span style="font-family:monospace">{{ $vehicle->plate }}</span>@if (! $loop->last), @endif
            @empty
                No vehicles
            @endforelse
        </span>
    </div>
    <div class="slip-row"><span>Arrived</span><span class="v">{{ \Carbon\Carbon::parse($visit->gate_checked_in_at)->format('d M Y, H:i') }}</span></div>
    @if ($visit->gate_note)
        <div class="slip-box"><div class="slip-label">Note</div>{{ $visit->gate_note }}</div>
    @endif
</div>
@endsection

@section('scripts')
<script src="{{ asset('js/JsBarcode.all.min.js') }}"></script>
<script>
    var el = document.getElementById('vip-code');
    JsBarcode(el, @json($visit->visit_code), { format: 'CODE128', displayValue: false, width: 1.4, height: 50, margin: 0 });
    el.setAttribute('preserveAspectRatio', 'none');
</script>
@endsection