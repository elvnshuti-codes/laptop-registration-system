@extends('layouts.app')

@section('title', 'VIP Pass')

@section('content')
<style>
    @media print {
        .navbar, .no-print, .alert { display: none !important; }
        body { background: #fff !important; }
        .pass-card { box-shadow: none !important; border: 2px dashed #000 !important; }
    }
</style>

<div class="row justify-content-center">
    <div class="col-md-7 col-lg-5">
        <div class="card pass-card shadow border-0 text-center">
            <div class="card-header bg-dark text-white py-3">
                <h5 class="mb-0">UNBS &middot; VIP Pass</h5>
            </div>
            <div class="card-body p-4">
                <div class="fs-4 fw-bold">{{ $employee->name }}</div>
                <div class="text-muted mb-3">{{ $employee->position ?: $employee->department }} &middot; {{ $employee->employee_id_number }}</div>

                <svg id="vip-barcode"></svg>
                <div class="font-monospace fs-5 fw-semibold">{{ $employee->vip_code }}</div>

                @if ($devices->isNotEmpty())
                    <div class="text-start border rounded p-3 mt-3">
                        <div class="small text-uppercase text-muted mb-1">Registered devices ({{ $devices->count() }})</div>
                        @foreach ($devices as $device)
                            <div class="small">{{ $loop->iteration }}. {{ $device->label() }}</div>
                        @endforeach
                    </div>
                @endif

                <div class="small text-muted mt-3">Scan this pass at Entry to check in and out with all devices.</div>
            </div>
        </div>

        <div class="text-center mt-3 no-print">
            <button type="button" class="btn btn-primary" onclick="window.print()">Print pass</button>
            <a href="{{ route('admin.vips.index') }}" class="btn btn-outline-secondary">Back</a>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="{{ asset('js/JsBarcode.all.min.js') }}"></script>
<script>
    JsBarcode('#vip-barcode', @json($employee->vip_code), { format: 'CODE128', displayValue: false, height: 70, margin: 0 });
</script>
@endsection