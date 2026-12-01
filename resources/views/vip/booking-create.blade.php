@extends('layouts.app')

@section('title', 'Book a VIP')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-dark text-white py-3">
                <h4 class="mb-0">Book a VIP</h4>
                <small class="opacity-75">The full details are captured now. On arrival the officer only scans the code and counts the entourage.</small>
            </div>
            <div class="card-body p-4">

                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('vip.booking.store') }}">
                    @csrf

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="name" class="form-label fw-semibold">VIP's full name</label>
                            <input type="text" id="name" name="name" class="form-control" value="{{ old('name') }}" maxlength="255" required autofocus>
                        </div>
                        <div class="col-md-6">
                            <label for="vip_title" class="form-label fw-semibold">Title</label>
                            <input type="text" id="vip_title" name="vip_title" class="form-control" value="{{ old('vip_title') }}"
                                   maxlength="120" placeholder="e.g. Minister of Trade" required>
                        </div>

                        <div class="col-md-8">
                            <label for="meeting_with" class="form-label fw-semibold">Host office or representative</label>
                            <input type="text" id="meeting_with" name="meeting_with" class="form-control" value="{{ old('meeting_with') }}" maxlength="255" required>
                        </div>
                        <div class="col-md-4">
                            <label for="vip_headcount" class="form-label fw-semibold">Expected people <span class="text-muted fw-normal">(optional)</span></label>
                            <input type="number" id="vip_headcount" name="vip_headcount" class="form-control" value="{{ old('vip_headcount') }}" min="1" max="500">
                        </div>

                        <div class="col-md-4">
                            <label for="expected_date" class="form-label fw-semibold">Expected date</label>
                            <input type="date" id="expected_date" name="expected_date" class="form-control"
                                   value="{{ old('expected_date', now()->toDateString()) }}" min="{{ now()->toDateString() }}" required>
                        </div>
                        <div class="col-md-3">
                            <label for="expected_time" class="form-label fw-semibold">Time <span class="text-muted fw-normal">(optional)</span></label>
                            <input type="time" id="expected_time" name="expected_time" class="form-control" value="{{ old('expected_time') }}">
                        </div>
                        <div class="col-md-5">
                            <label for="visitor_mobile_number" class="form-label fw-semibold">Contact number <span class="text-muted fw-normal">(optional)</span></label>
                            <input type="text" id="visitor_mobile_number" name="visitor_mobile_number" class="form-control" value="{{ old('visitor_mobile_number') }}" maxlength="20">
                        </div>

                        <div class="col-md-5">
                            <label for="id_document_type" class="form-label fw-semibold">ID document</label>
                            <select id="id_document_type" name="id_document_type" class="form-select" required>
                                <option value="">Select...</option>
                                @foreach (['National ID', 'Passport', 'Driving Permit', 'Other'] as $d)
                                    <option value="{{ $d }}" @selected(old('id_document_type') === $d)>{{ $d }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-7">
                            <label for="id_document_number" class="form-label fw-semibold">Document number</label>
                            <input type="text" id="id_document_number" name="id_document_number" class="form-control" value="{{ old('id_document_number') }}" maxlength="50" required>
                        </div>
                        <div class="col-12" id="id-other-box" style="display: none;">
                            <label for="id_document_other" class="form-label fw-semibold">Name of the other document</label>
                            <input type="text" id="id_document_other" name="id_document_other" class="form-control" value="{{ old('id_document_other') }}" maxlength="255">
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-lg">Create booking</button>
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
        const type = document.getElementById('id_document_type');
        const box = document.getElementById('id-other-box');
        const other = document.getElementById('id_document_other');

        function sync() {
            const isOther = type.value === 'Other';
            box.style.display = isOther ? '' : 'none';
            other.required = isOther;
        }

        type.addEventListener('change', sync);
        sync();
    })();
</script>
@endsection