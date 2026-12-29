@extends('feedback.layout')

@section('title', 'Gadget request')
@section('subtitle', 'Gadget request for staff')
@section('footer', 'The code works once, for 8 hours. Give it only to the person you choose.')

@section('content')
@php $issuedRequest = $issued ? $waiting->firstWhere('id', $issued) : null; @endphp

<div class="d-flex justify-content-between align-items-start gap-2 mb-3">
    <div>
        <div class="fw-semibold">{{ $owner->name }}</div>
        <div class="small text-muted"><span class="font-monospace">{{ $owner->employee_id_number }}</span> &middot; {{ $owner->department }}</div>
    </div>
    <form method="POST" action="{{ route('delegation.finish') }}">@csrf<button class="btn btn-sm btn-outline-secondary">Finish</button></form>
</div>

@if ($issuedRequest)
    <div class="border border-success border-2 rounded p-3 mb-4 text-center">
        <div class="text-success fw-semibold">Your code is ready</div>
        <div class="display-4 fw-bold font-monospace" style="letter-spacing: 6px">{{ $issuedRequest->code }}</div>
        <div class="small">{{ $issuedRequest->directionLabel() }} for {{ $issuedRequest->delegate_name }}. Valid until {{ $issuedRequest->expires_at->format('d M Y, H:i') }}. It works once.</div>
        <div class="small text-muted mt-1">A copy was sent to your e-mail{{ $owner->phone ? ' and phone' : '' }}. Give the code to {{ $issuedRequest->delegate_name }}, who must bring their ID to the Entry checkpoint.</div>
    </div>
@endif

@if ($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach ($errors->unique() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if ($waiting->isNotEmpty())
    <h2 class="h6 text-uppercase text-muted">Your requests that are waiting</h2>
    <div class="list-group mb-4">
        @foreach ($waiting as $w)
            <div class="list-group-item">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <span class="font-monospace fw-bold fs-5">{{ $w->code }}</span>
                        <span class="badge bg-secondary">{{ $w->directionLabel() }}</span>
                        <div class="small">For {{ $w->delegate_name }} &middot; valid until {{ $w->expires_at->format('d M, H:i') }}</div>
                        <div class="small text-muted">@foreach ($w->devices as $row){{ $row->device->label() }}@if (! $loop->last); @endif @endforeach</div>
                    </div>
                    <form method="POST" action="{{ route('delegation.cancel', $w) }}" onsubmit="return confirm('Cancel this request?')">
                        @csrf<button class="btn btn-sm btn-outline-danger">Cancel</button>
                    </form>
                </div>
            </div>
        @endforeach
    </div>
@endif

<h2 class="h5">New request</h2>

@if ($rows->isEmpty())
    <div class="alert alert-info">You have no registered gadgets. The Registration Officer can register them for you.</div>
@else
<form method="POST" action="{{ route('delegation.store') }}" id="delegation-form">
    @csrf

    <div class="mb-3">
        <div class="fw-semibold mb-1">1. What should be done?</div>
        <div class="form-check">
            <input class="form-check-input" type="radio" name="direction" id="dir_in" value="in" @checked(old('direction') === 'in') required>
            <label class="form-check-label" for="dir_in">Check my gadgets <strong>in</strong> (bring them into the premises)</label>
        </div>
        <div class="form-check">
            <input class="form-check-input" type="radio" name="direction" id="dir_out" value="out" @checked(old('direction') === 'out')>
            <label class="form-check-label" for="dir_out">Check my gadgets <strong>out</strong> (take them out of the premises)</label>
        </div>
    </div>

    @foreach (['in' => 'Which gadgets are going in?', 'out' => 'Which gadgets are coming out?'] as $dir => $heading)
        <div class="mb-3 gadget-list" data-dir="{{ $dir }}" style="display:none">
            <div class="fw-semibold mb-1">2. {{ $heading }}</div>
            @foreach ($rows as $row)
                @php $device = $row['device']; $reason = $row[$dir]; @endphp
                <div class="form-check border rounded p-2 ps-4 mb-2 {{ $reason ? 'bg-light text-muted' : '' }}">
                    <input class="form-check-input" type="checkbox" name="devices_{{ $dir }}[]" id="d_{{ $dir }}_{{ $device->id }}" value="{{ $device->id }}"
                           @disabled($reason !== null) @checked(in_array($device->id, (array) old("devices_{$dir}", [])))>
                    <label class="form-check-label w-100" for="d_{{ $dir }}_{{ $device->id }}">
                        <span class="fw-semibold">{{ $device->owner_type === 'organization' ? 'UNBS' : 'Personal' }} {{ $device->device_type }} {{ $device->make_model }}</span>
                        <span class="font-monospace small">{{ $device->sticker_code }}</span>
                        @if ($reason)<div class="small text-danger">{{ $reason }}</div>@endif
                    </label>
                </div>
            @endforeach
        </div>
    @endforeach

    <div class="mb-3">
        <div class="fw-semibold mb-1">3. Who will do it?</div>
        <div class="form-check">
            <input class="form-check-input" type="radio" name="delegate_type" id="t_staff" value="staff" @checked(old('delegate_type') === 'staff') required>
            <label class="form-check-label" for="t_staff">A UNBS staff member</label>
        </div>
        <div class="form-check">
            <input class="form-check-input" type="radio" name="delegate_type" id="t_other" value="other" @checked(old('delegate_type') === 'other')>
            <label class="form-check-label" for="t_other">Someone who is not UNBS staff</label>
        </div>
    </div>

    <div id="box_staff" class="mb-3" style="display:none">
        <label for="delegate_staff_id" class="form-label">Their employee ID</label>
        <input type="text" id="delegate_staff_id" name="delegate_staff_id" class="form-control text-uppercase" value="{{ old('delegate_staff_id') }}" autocomplete="off">
        <div class="form-text">We fill in their name and department from the staff list.</div>
    </div>

    <div id="box_other" class="mb-3" style="display:none">
        <div class="mb-2">
            <label for="delegate_name" class="form-label">Full name</label>
            <input type="text" id="delegate_name" name="delegate_name" class="form-control" value="{{ old('delegate_name') }}" maxlength="120">
        </div>
        <div class="row g-2 mb-2">
            <div class="col-sm-5">
                <label for="delegate_id_type" class="form-label">Type of ID</label>
                <select id="delegate_id_type" name="delegate_id_type" class="form-select">
                    <option value="">Choose...</option>
                    @foreach ($idTypes as $type)
                        <option value="{{ $type }}" @selected(old('delegate_id_type') === $type)>{{ $type }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-7">
                <label for="delegate_id_number" class="form-label">ID number</label>
                <input type="text" id="delegate_id_number" name="delegate_id_number" class="form-control text-uppercase" value="{{ old('delegate_id_number') }}" maxlength="50" autocomplete="off">
            </div>
        </div>
        <div>
            <label for="delegate_phone" class="form-label">Their phone number <span class="text-muted">(optional)</span></label>
            <input type="tel" id="delegate_phone" name="delegate_phone" class="form-control" value="{{ old('delegate_phone') }}" placeholder="0772 123456">
        </div>
        <div class="form-text">The delegate must show this same ID at the checkpoint. These details are kept for 5 years for security.</div>
    </div>

    <div class="form-check mb-3">
        <input class="form-check-input" type="checkbox" name="confirm" id="confirm" value="1" required>
        <label class="form-check-label" for="confirm">I confirm that I am asking this person to handle my gadgets, and I am responsible for them.</label>
    </div>

    <button type="submit" id="go" class="btn btn-lg w-100 text-white" style="background:#084090">Get my code</button>
</form>

<script>
    (function () {
        function sync() {
            var dir = (document.querySelector('input[name=direction]:checked') || {}).value;
            document.querySelectorAll('.gadget-list').forEach(function (box) {
                var show = box.dataset.dir === dir;
                box.style.display = show ? '' : 'none';
                // Only the visible list is sent.
                box.querySelectorAll('input[type=checkbox]').forEach(function (c) { c.dataset.hidden = show ? '' : '1'; });
            });
            var type = (document.querySelector('input[name=delegate_type]:checked') || {}).value;
            document.getElementById('box_staff').style.display = type === 'staff' ? '' : 'none';
            document.getElementById('box_other').style.display = type === 'other' ? '' : 'none';
        }
        document.querySelectorAll('input[name=direction], input[name=delegate_type]').forEach(function (r) { r.addEventListener('change', sync); });
        document.getElementById('delegation-form').addEventListener('submit', function () {
            var b = document.getElementById('go'); b.disabled = true; b.textContent = 'Please wait...';
        });
        sync();
    })();
</script>
@endif
@endsection