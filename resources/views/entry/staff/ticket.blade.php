@extends('layouts.app')

@section('title', 'Staff Ticket')

@section('content')
@include('layouts._thermal')
@php
    // An open entry lists only the devices still inside; a closed entry lists everything it carried.
    $rows = $entry->checked_out_at
        ? $entry->devices
        : $entry->devices->filter(fn ($row) => $row->open_device_id);
    $updated = $rows->contains(fn ($row) => $row->added_at && $row->added_at->gt($entry->checked_in_at->copy()->addMinute()));
@endphp

@if (session('print_ticket'))
    <div class="alert alert-warning text-center no-print">
        <strong>Print the new ticket now.</strong> It lists every device inside, including those left from earlier days. Take back and destroy any older ticket.
    </div>
@endif

<div class="no-print text-center mb-3">
    <div class="d-flex gap-2 justify-content-center flex-wrap">
        <button type="button" class="btn btn-primary btn-lg" onclick="window.print()">Print ticket</button>
        <a href="{{ route('entry.staff.index') }}" class="btn btn-outline-secondary btn-lg">Next check-in</a>
    </div>
    <div class="text-muted small mt-2">Prints on the 80 mm roll: receipt printer, paper 80 mm, margins None, headers and footers off.</div>
</div>

<div class="slip">
    <div class="slip-head">
        <img src="{{ asset('images/unbs-logo.png') }}" alt="UNBS">
        <div>
            <div class="slip-org">UNBS</div>
            <div class="slip-title">Staff device pass{{ $updated ? ' (updated)' : '' }}</div>
        </div>
    </div>

    <div style="font-weight:800; font-size:12pt">{{ $entry->employee->name }}</div>
    <div style="font-size:9pt">
        <span style="font-family:monospace">{{ $entry->employee->employee_id_number }}</span> &middot; {{ $entry->employee->department }}
    </div>

    <div class="slip-box">
        <div class="slip-label">Devices inside</div>
        @foreach ($rows as $row)
            <div style="margin-top:1.5mm; padding-top:1.5mm; {{ $loop->first ? '' : 'border-top:1px dotted #000;' }}">
                <div><strong>{{ $row->device->owner_type === 'organization' ? 'UNBS' : 'Personal' }} {{ $row->device->device_type }} {{ $row->device->make_model }}</strong></div>
                <div style="font-size:8.5pt">
                    @if ($row->device->asset_tag) Tag {{ $row->device->asset_tag }} &middot; @endif
                    @if ($row->device->serial_number) Serial {{ $row->device->serial_number }} &middot; @endif
                    <span style="font-family:monospace">{{ $row->device->sticker_code }}</span>
                </div>
                <div style="font-size:8.5pt">In {{ ($row->addedOn() ?? $entry->checked_in_at)->format('d M H:i') }}@if ($row->left_reason) &middot; left inside: {{ $row->left_reason }}@endif</div>
            </div>
        @endforeach
    </div>

    {{-- The token is only a barcode: the code is never printed as text. --}}
    <svg id="token-barcode" class="slip-barcode" style="margin-top:3mm"></svg>

    <div style="font-size:8.5pt">
        {{ ucfirst($entry->location) }} &middot; First in {{ $entry->checked_in_at->format('d M Y H:i') }}<br>
        Officer: {{ $entry->checkedInBy->name }}
    </div>

    <div class="slip-foot"><strong>Keep this ticket. Show it when you leave.</strong></div>
</div>
@endsection

@section('scripts')
<script src="{{ asset('js/JsBarcode.all.min.js') }}"></script>
<script>
    var el = document.getElementById('token-barcode');
    JsBarcode(el, @json($entry->token), { format: 'CODE128', width: 1.4, height: 50, displayValue: false, margin: 0 });
    el.setAttribute('preserveAspectRatio', 'none');
    @if (session('print_ticket'))
        // Devices were just added: open the print dialog for the updated ticket.
        window.addEventListener('load', () => setTimeout(() => window.print(), 400));
    @endif
</script>
@endsection