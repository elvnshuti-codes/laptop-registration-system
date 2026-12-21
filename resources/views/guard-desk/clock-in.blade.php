@extends('layouts.app')

@section('title', 'Clock out')

@section('content')
<div class="row justify-content-center">
<div class="col-lg-8">

    <div class="card shadow-sm border-0 mb-3">
        <div class="card-body d-flex justify-content-between align-items-center">
            <div>
                <div class="text-muted small">Clocking out</div>
                <h3 class="mb-0">{{ $duty->officer->display_name }}</h3>
                <div class="font-monospace text-muted">{{ $duty->officer->guard_number }}@if ($duty->officer->unit) &middot; {{ $duty->officer->unit->name }}@endif</div>
            </div>
            <div class="text-end">
                <div>{{ $duty->post->label() }} &middot; {{ $duty->shift->name }} shift</div>
                <div class="text-muted small">On duty since {{ $duty->checked_in_at->format('d M, H:i') }}</div>
            </div>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('guarddesk.clockout', $duty) }}" id="clockout-form" autocomplete="off">
        @csrf

        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white fw-semibold">Clock-out code</div>
            <div class="card-body">
                <label class="form-label">The code on the ticket, or in the SMS the officer received</label>
                <input type="text" name="code" class="form-control form-control-lg text-uppercase font-monospace" style="max-width:14rem;font-size:2rem;letter-spacing:4px"
                       maxlength="6" value="{{ old('code') }}" autofocus required autocomplete="off" placeholder="K482">
            </div>
        </div>

        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white fw-semibold">Weapons and tools handed back</div>
            @if ($duty->items->isEmpty())
                <div class="card-body text-muted">The officer took no weapons or tools.</div>
            @else
                <ul class="list-group list-group-flush">
                    @foreach ($duty->items as $item)
                        <li class="list-group-item">
                            <div class="row g-2 align-items-center">
                                <div class="col-md-5">
                                    <div class="fw-semibold fs-5">{{ $item->quantity }} &times; {{ $item->label() }}</div>
                                    @if ($item->seal_numbers)
                                        <div class="small text-muted">Seal: <span class="font-monospace">{{ $item->seal_numbers }}</span></div>
                                    @endif
                                    @if ($item->note)
                                        <div class="small text-muted">{{ $item->note }}</div>
                                    @endif
                                </div>
                                <div class="col-md-3">
                                    <div class="form-check form-switch fs-5">
                                        <input class="form-check-input returned" type="checkbox" role="switch" id="ret-{{ $item->id }}"
                                               name="returned[{{ $item->id }}]" value="1" @checked(old("returned.{$item->id}"))>
                                        <label class="form-check-label" for="ret-{{ $item->id }}">Handed back</label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <input type="text" class="form-control reason" name="reason[{{ $item->id }}]" maxlength="255"
                                           value="{{ old("reason.{$item->id}") }}" placeholder="Why not handed back?">
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-danger btn-lg" id="go">Clock out</button>
            <a href="{{ route('guarddesk.index') }}" class="btn btn-outline-secondary btn-lg">Cancel</a>
        </div>
    </form>
</div>
</div>
@endsection

@section('scripts')
<script>
    // The reason box is only needed for an item that was not handed back.
    document.querySelectorAll('.returned').forEach(function (box) {
        var reason = box.closest('li').querySelector('.reason');
        function sync() { reason.disabled = box.checked; if (box.checked) { reason.value = ''; } }
        box.addEventListener('change', sync);
        sync();
    });

    document.getElementById('clockout-form').addEventListener('submit', function () {
        var go = document.getElementById('go');
        go.disabled = true;
        go.textContent = 'Saving...';
    });
</script>
@endsection