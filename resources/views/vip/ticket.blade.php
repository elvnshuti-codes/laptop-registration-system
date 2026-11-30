@extends('layouts.app')

@section('title', 'VIP Ticket')

@section('content')
<style>
    @media print {
        .navbar, .no-print, .alert { display: none !important; }
        body { background: #fff !important; }
        .ticket-card { box-shadow: none !important; border: 2px dashed #000 !important; }
    }
</style>

<div class="row justify-content-center">
    <div class="col-md-8 col-lg-6">
        <div class="card ticket-card shadow border-0 text-center">
            <div class="card-header bg-dark text-white py-3">
                <h5 class="mb-0">UNBS &middot; VIP Visitor Ticket</h5>
            </div>
            <div class="card-body p-4">
                @if ($canSee)
                    <div class="fs-3 fw-bold">{{ $visit->name }}</div>
                    <div class="text-muted mb-3">{{ $visit->vip_title }}</div>
                @else
                    <div class="fs-3 fw-bold mb-3">VIP</div>
                @endif

                <svg id="vip-code"></svg>
                <div class="font-monospace fw-semibold mb-3">{{ $visit->visit_code }}</div>

                <table class="table table-borderless table-sm text-start mb-0">
                    <tr><th class="text-muted fw-normal">Host</th><td>{{ $visit->vip_host }}</td></tr>
                    <tr><th class="text-muted fw-normal">People</th><td>{{ $visit->vip_headcount }}</td></tr>
                    <tr>
                        <th class="text-muted fw-normal">Cars</th>
                        <td>
                            @forelse ($visit->vehicles as $vehicle)
                                <span class="font-monospace">{{ $vehicle->plate }}</span>@if (! $loop->last), @endif
                            @empty
                                No vehicles
                            @endforelse
                        </td>
                    </tr>
                    <tr><th class="text-muted fw-normal">Arrived</th><td>{{ \Carbon\Carbon::parse($visit->gate_checked_in_at)->format('d M Y, H:i') }}</td></tr>
                    @if ($visit->gate_note)
                        <tr><th class="text-muted fw-normal">Note</th><td>{{ $visit->gate_note }}</td></tr>
                    @endif
                </table>
            </div>
        </div>

        <div class="text-center mt-3 no-print">
            <button type="button" class="btn btn-primary" onclick="window.print()">Print ticket</button>
            <a href="{{ route('vip.index') }}" class="btn btn-outline-secondary">Back to VIP visitors</a>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="{{ asset('js/JsBarcode.all.min.js') }}"></script>
<script>
    JsBarcode('#vip-code', @json($visit->visit_code), { format: 'CODE128', displayValue: false, height: 70, margin: 0 });
</script>
@endsection