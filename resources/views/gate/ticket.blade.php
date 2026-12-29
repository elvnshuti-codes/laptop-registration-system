@extends('layouts.app')

@section('title', 'Visitor Ticket')

@section('content')
@include('layouts._thermal')

<div class="no-print text-center mb-3">
    <div class="d-flex justify-content-center gap-2 flex-wrap">
        <button type="button" class="btn btn-primary btn-lg" onclick="window.print()">Print Ticket</button>
        @if ($visit->site === 'rig')
            <a href="{{ route('entry.visits.show', $visit) }}" class="btn btn-success btn-lg">Register the visitor's devices</a>
            <a href="{{ route('rig.create') }}" class="btn btn-outline-secondary btn-lg">Check in another visitor</a>
            <a href="{{ route('rig.index') }}" class="btn btn-outline-secondary btn-lg">Back to the Rig</a>
        @else
            <a href="{{ route('gate.create') }}" class="btn btn-outline-secondary btn-lg">Check in another visitor</a>
        @endif
    </div>
    <div class="text-muted small mt-2">Prints on the 80 mm roll. In the print window choose the receipt printer, paper 80 mm, margins None, and turn off headers and footers.</div>
</div>

<div class="slip">
    <div class="slip-head">
        <img src="{{ asset('images/unbs-logo.png') }}" alt="UNBS">
        <div>
            <div class="slip-org">UNBS</div>
            <div class="slip-title">Visitor pass{{ $visit->site === 'rig' ? ' · Rig' : '' }}</div>
        </div>
    </div>

    <div class="slip-label text-center">Visit code</div>
    <div class="slip-code">{{ $visit->visit_code }}</div>

    {{-- The barcode carries the code with hyphens; the printed text keeps the slashes. --}}
    <svg id="visit-barcode" class="slip-barcode" data-code="{{ str_replace('/', '-', $visit->visit_code) }}"></svg>

    <div class="slip-row"><span>Name</span><span class="v">{{ $visit->name }}</span></div>
    <div class="slip-row">
        <span>Purpose</span>
        <span class="v">{{ $visit->purpose }}@if ($visit->purpose_other): {{ $visit->purpose_other }}@endif</span>
    </div>
    <div class="slip-row"><span>Visitor card</span><span class="v">{{ $visit->visitor_card_number }}</span></div>
    @if ($visit->arrival)
        <div class="slip-row"><span>Arrived by</span><span class="v">{{ $visit->arrival->label() }}</span></div>
    @endif
    <div class="slip-row"><span>Checked in</span><span class="v">{{ \Carbon\Carbon::parse($visit->gate_checked_in_at)->format('d M Y, H:i') }}</span></div>

    @if ($visit->gate_note || $visit->delivery_to)
        <div class="slip-box">
            <div class="slip-label">Gate note</div>
            @if ($visit->delivery_to)
                <div><strong>Delivery to {{ $visit->delivery_to === 'stores' ? 'UNBS Stores' : 'an individual' }}</strong></div>
            @endif
            @if ($visit->gate_note)
                <div>{{ $visit->gate_note }}</div>
            @endif
        </div>
    @endif

    @if ($visit->detail)
        <div class="slip-box">
            <div class="slip-label">Visit details</div>
            @if ($visit->detail->department || $visit->detail->person_to_see)
                <div><strong>{{ collect([$visit->detail->department, $visit->detail->person_to_see])->filter()->implode(' · ') }}</strong></div>
            @endif
            <div>{{ $visit->detail->details }}</div>
        </div>
    @endif

    @if ($visit->waivers->isNotEmpty())
        <div class="slip-box">
            <div class="slip-label">Waived by the officer in command</div>
            @foreach ($visit->waivers as $waiver)
                <div>{{ $waiver->label() }}</div>
            @endforeach
            <div style="font-size:8pt">
                {{ $visit->waivers->first()->reason }}
                @if ($visit->waivers->first()->note) &middot; {{ $visit->waivers->first()->note }} @endif
                &middot; recorded by {{ $visit->waivers->first()->recorder?->name }}
            </div>
        </div>
    @endif

    @if ($visit->security)
        <div class="slip-box">
            <div class="slip-label">Security officer</div>
            <div><strong>{{ $visit->security->force }} &middot; {{ $visit->security->officer_rank }}</strong></div>

            @if ($visit->arms->isNotEmpty())
                <div class="slip-label mt-1">Arms left at the gate</div>
                @foreach ($visit->arms as $arm)
                    <div style="font-size:9pt">{{ $loop->iteration }}. {{ $arm->summary() }}</div>
                @endforeach
            @endif

            @if ($visit->security->locker_number)
                <div style="font-size:9pt">Arms and belongings kept in locker <strong>{{ $visit->security->locker_number }}</strong></div>
            @endif
            <div style="font-size:9pt">Handled by <strong>{{ $visit->security->handler->name }}</strong></div>
        </div>
    @endif

    @if ($visit->leftItems->isNotEmpty())
        <div class="slip-box">
            <div class="slip-label">Left at the gate</div>
            @foreach ($visit->leftItems as $item)
                <div>
                    {{ $item->quantity }} &times; {{ $item->colour }} {{ $item->item_name }}
                    @if ($item->notes) ({{ $item->notes }}) @endif
                </div>
            @endforeach
            <div style="font-size:9pt">Handled by <strong>{{ $visit->leftItems->first()->handler->name }}</strong></div>
        </div>
    @endif

    @if ($visit->feedbackUrl())
        <div class="slip-box" style="text-align:center">
            <div class="slip-label">Rate your visit</div>
            <div id="feedback-qr" data-url="{{ $visit->feedbackUrl() }}" style="width:28mm; height:28mm; margin:1mm auto"></div>
            <div style="font-size:8pt">Scan with your phone after your visit</div>
        </div>
    @endif

    <div class="slip-foot">Keep this pass visible and return it at the gate when leaving.</div>
</div>
@endsection

@section('scripts')
<script src="{{ asset('js/JsBarcode.all.min.js') }}"></script>
<script src="{{ asset('js/qrcode.js') }}"></script>
<script>
    var el = document.getElementById('visit-barcode');
    JsBarcode(el, el.dataset.code, {
        format: 'CODE128',
        width: 1.4,
        height: 50,
        displayValue: false,
        margin: 0
    });
    // Let the barcode shrink to the slip instead of running off it.
    el.setAttribute('preserveAspectRatio', 'none');

    // The QR code carries the visitor's private feedback link.
    var qrBox = document.getElementById('feedback-qr');
    if (qrBox && window.qrcode) {
        var qr = qrcode(0, 'M');
        qr.addData(qrBox.dataset.url);
        qr.make();
        qrBox.innerHTML = qr.createSvgTag({ cellSize: 4, margin: 0, scalable: true });
        var svg = qrBox.querySelector('svg');
        svg.style.width = '100%';
        svg.style.height = '100%';
    }
</script>
@endsection