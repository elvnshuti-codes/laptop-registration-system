@extends('layouts.app')

@section('title', 'Items Returned')

@section('content')
@include('layouts._thermal')

<div class="no-print text-center mb-3">
    <div class="d-flex gap-2 justify-content-center flex-wrap">
        <button type="button" class="btn btn-primary btn-lg" onclick="window.print()">Print Receipt</button>
        <a href="{{ route($cp . '.done', $visit) }}" class="btn btn-outline-secondary btn-lg">Continue</a>
    </div>
    <div class="text-muted small mt-2">Prints on the 80 mm roll: receipt printer, paper 80 mm, margins None, headers and footers off.</div>
</div>

<div class="slip">
    <div class="slip-head">
        <img src="{{ asset('images/unbs-logo.png') }}" alt="UNBS">
        <div>
            <div class="slip-org">UNBS</div>
            <div class="slip-title">Items returned</div>
        </div>
    </div>

    <div class="slip-row"><span>Visitor</span><span class="v">{{ $visit->name }}</span></div>
    <div class="slip-row"><span>Visit code</span><span class="v" style="font-family:monospace">{{ $visit->visit_code }}</span></div>
    <div class="slip-row"><span>Visitor card</span><span class="v">{{ $visit->visitor_card_number }}</span></div>
    <div class="slip-row"><span>Checked out</span><span class="v">{{ \Carbon\Carbon::parse($visit->gate_checked_out_at)->format('d M Y, H:i') }}</span></div>

    @if ($visit->security)
        <div class="slip-box">
            <div class="slip-label">Security officer</div>
            <div>
                {{ $visit->security->force }} &middot; {{ $visit->security->officer_rank }}
                &mdash; protecting {{ $visit->security->vip_name }} ({{ $visit->security->vip_title }})
            </div>
        </div>
    @endif

    @if ($visit->arms->isNotEmpty())
        <div class="slip-box">
            <div class="slip-label">Arms</div>
            @foreach ($visit->arms as $arm)
                <div style="margin-top:1.5mm">
                    <div>{{ $arm->summary() }}</div>
                    @if ($arm->returned_at)
                        <div style="font-size:8.5pt">&#10003; Returned {{ $arm->returned_at->format('d M Y, H:i') }} &middot; {{ $arm->returner?->name }}</div>
                    @else
                        <div style="font-size:8.5pt"><strong>&#10007; NOT RETURNED:</strong> {{ $arm->not_returned_reason }} &middot; recorded by {{ $arm->returner?->name }}</div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    @if ($visit->leftItems->isNotEmpty())
        <div class="slip-box">
            <div class="slip-label">Belongings</div>
            @foreach ($visit->leftItems as $item)
                <div style="margin-top:1.5mm">
                    <div>{{ $item->quantity }} &times; {{ $item->colour }} {{ $item->item_name }}</div>
                    @if ($item->returned_at)
                        <div style="font-size:8.5pt">&#10003; Returned {{ $item->returned_at->format('d M Y, H:i') }} &middot; {{ $item->returner?->name }}</div>
                    @else
                        <div style="font-size:8.5pt"><strong>&#10007; NOT RETURNED:</strong> {{ $item->not_returned_reason }} &middot; recorded by {{ $item->returner?->name }}</div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    <div class="slip-foot" style="text-align:left">
        <div class="slip-label">Visitor signature</div>
        <div style="margin:6mm 0 2mm; border-bottom:1px solid #000"></div>
        <div>Gate officer: <strong>{{ auth()->user()->name }}</strong></div>
    </div>
</div>
@endsection