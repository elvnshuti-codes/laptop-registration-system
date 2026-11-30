@extends('layouts.app')

@section('title', 'Register a VIP')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-dark text-white py-3">
                <h4 class="mb-0">Register a VIP</h4>
                <small class="opacity-75">For a VIP who arrives without a booking. Entry and Reception are skipped.</small>
            </div>
            <div class="card-body p-4">

                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('vip.store') }}">
                    @csrf

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="name" class="form-label fw-semibold">VIP's name</label>
                            <input type="text" id="name" name="name" class="form-control" value="{{ old('name') }}" maxlength="255" required autofocus>
                        </div>
                        <div class="col-md-6">
                            <label for="vip_title" class="form-label fw-semibold">Title</label>
                            <input type="text" id="vip_title" name="vip_title" class="form-control" value="{{ old('vip_title') }}"
                                   maxlength="120" placeholder="e.g. Minister of Trade" required>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-8">
                            <label for="vip_host" class="form-label fw-semibold">Host office or representative</label>
                            <input type="text" id="vip_host" name="vip_host" class="form-control" value="{{ old('vip_host') }}"
                                   maxlength="150" placeholder="Who is receiving the VIP?" required>
                        </div>
                        <div class="col-md-4">
                            <label for="vip_headcount" class="form-label fw-semibold">People in the entourage</label>
                            <input type="number" id="vip_headcount" name="vip_headcount" class="form-control" value="{{ old('vip_headcount') }}"
                                   min="1" max="500" placeholder="Include the VIP" required>
                        </div>
                    </div>

                    <div class="border rounded p-3 mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label fw-semibold mb-0">Number plate of every car</label>
                            <div class="form-check mb-0">
                                <input class="form-check-input" type="checkbox" id="no_vehicles" name="no_vehicles" value="1" @checked(old('no_vehicles'))>
                                <label class="form-check-label" for="no_vehicles">No vehicles</label>
                            </div>
                        </div>
                        <div id="plate_box">
                            <div id="plate_rows">
                                @foreach (old('plates', ['']) as $plate)
                                    <div class="input-group mb-2 plate-row">
                                        <input type="text" name="plates[]" class="form-control text-uppercase" value="{{ $plate }}" maxlength="20" placeholder="e.g. UAB 123X">
                                        <button type="button" class="btn btn-outline-danger remove-plate" title="Remove">&times;</button>
                                    </div>
                                @endforeach
                            </div>
                            <button type="button" id="add_plate" class="btn btn-sm btn-outline-primary">+ Add another car</button>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-5">
                            <label for="site" class="form-label fw-semibold">Where is the VIP?</label>
                            <select id="site" name="site" class="form-select">
                                @foreach ($sites as $key => $label)
                                    <option value="{{ $key }}" @selected(old('site', $defaultSite) === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-7">
                            <label for="gate_note" class="form-label fw-semibold">Note <span class="text-muted fw-normal">(optional)</span></label>
                            <input type="text" id="gate_note" name="gate_note" class="form-control" value="{{ old('gate_note') }}" maxlength="500">
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-lg">Register and print ticket</button>
                        <a href="{{ route('vip.index') }}" class="btn btn-outline-secondary btn-lg">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    (function () {
        const rows = document.getElementById('plate_rows');
        const box = document.getElementById('plate_box');
        const none = document.getElementById('no_vehicles');

        function sync() {
            box.style.display = none.checked ? 'none' : '';
            box.querySelectorAll('input').forEach(function (el) { el.disabled = none.checked; });
        }

        document.getElementById('add_plate').addEventListener('click', function () {
            const clone = rows.querySelector('.plate-row').cloneNode(true);
            clone.querySelector('input').value = '';
            rows.appendChild(clone);
            clone.querySelector('input').focus();
        });

        rows.addEventListener('click', function (e) {
            const btn = e.target.closest('.remove-plate');
            if (!btn) return;
            if (rows.querySelectorAll('.plate-row').length > 1) btn.closest('.plate-row').remove();
            else btn.closest('.plate-row').querySelector('input').value = '';
        });

        none.addEventListener('change', sync);
        sync();
    })();
</script>
@endsection