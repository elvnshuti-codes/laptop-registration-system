@extends('layouts.app')

@section('title', 'Delegated gadgets')

@section('content')
@php
    $in = $d->direction === 'in';
    $isStaff = $d->delegate_type === 'staff';
    $delegateName = $isStaff ? ($d->delegateEmployee?->name ?? $d->delegate_name) : $d->delegate_name;
    $expected = $d->devices->map(fn ($row) => [
        'code' => strtoupper($row->device->sticker_code),
        'label' => $row->device->label(),
    ])->values();
@endphp

<div class="row justify-content-center">
    <div class="col-lg-8">
        <a href="{{ route('entry.delegated.index') }}" class="text-decoration-none">&larr; Delegated gadgets</a>

        <div class="card shadow-sm border-0 mt-2">
            <div class="card-header {{ $in ? 'bg-success' : 'bg-warning' }} {{ $in ? 'text-white' : 'text-dark' }} py-3">
                <h4 class="mb-0">Delegated {{ $in ? 'check-in' : 'check-out' }}
                    <span class="font-monospace float-end">{{ $d->code }}</span></h4>
                <small>Valid until {{ $d->expires_at->format('d M H:i') }}. Works once.</small>
            </div>
            <div class="card-body p-4">

                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                        </ul>
                    </div>
                @endif

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <div class="border rounded p-3 h-100">
                            <div class="small text-uppercase text-muted">Gadget owner</div>
                            <div class="fs-5 fw-semibold">{{ $d->employee->name }}</div>
                            <div class="small text-muted">
                                <span class="font-monospace">{{ $d->employee->employee_id_number }}</span>
                                &middot; {{ $d->employee->department }}
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="border border-2 border-primary rounded p-3 h-100">
                            <div class="small text-uppercase text-muted">{{ $in ? 'Bringing them in' : 'Collecting them' }}</div>
                            <div class="fs-5 fw-semibold">{{ $delegateName }}</div>
                            <div class="small text-muted">
                                {{ $isStaff ? 'UNBS staff' : 'Not UNBS staff' }}
                                @if ($isStaff && ($d->delegateEmployee?->department ?? $d->delegate_department))
                                    &middot; {{ $d->delegateEmployee?->department ?? $d->delegate_department }}
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Step 2: the delegate's ID --}}
                @unless ($idOk)
                    <div class="alert alert-primary">
                        <strong>Step 2 of 3: check the ID.</strong>
                        Ask <strong>{{ $delegateName }}</strong> for
                        {{ $isStaff ? 'their UNBS staff ID card' : 'the ' . ($d->delegate_id_type ?: 'ID') . ' they gave in the request' }}.
                        Scan the barcode or type the number from the document.
                    </div>

                    @if ($idLocked)
                        <div class="alert alert-danger">
                            Too many numbers did not match. Do not hand over any gadget. Send this person to the IT department, or ask an Administrator.
                        </div>
                    @else
                        <form method="POST" action="{{ route('entry.delegated.id', $d) }}">
                            @csrf
                            <div class="input-group input-group-lg">
                                <input type="text" name="id_number" id="id_number" autofocus autocomplete="off" maxlength="60"
                                       class="form-control text-uppercase font-monospace @error('id_number') is-invalid @enderror"
                                       placeholder="Scan or type the ID number" required>
                                <button type="submit" class="btn btn-primary">Check ID</button>
                                @error('id_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </form>
                    @endif
                @else
                    <div class="alert alert-success py-2">
                        <strong>ID matched:</strong> {{ $delegateName }}
                        &middot; <span class="font-monospace">{{ $isStaff ? $d->delegateEmployee?->employee_id_number : $d->delegate_id_number }}</span>
                    </div>

                <form method="POST" action="{{ route('entry.delegated.complete', $d) }}" id="complete-form">
                    @csrf

                    <h5>Step 3 of 3: scan each gadget's sticker</h5>
                    <div class="input-group mb-2">
                        <input type="text" id="scan" class="form-control form-control-lg text-uppercase" placeholder="Scan or type a sticker code" autocomplete="off">
                        <button type="button" class="btn btn-outline-primary" id="scan-add">Add</button>
                    </div>
                    <div id="scan-error" class="text-danger small mb-2 d-none"></div>

                    <ul class="list-group mb-4" id="gadgets">
                        @foreach ($expected as $g)
                            <li class="list-group-item d-flex justify-content-between align-items-center" data-code="{{ $g['code'] }}">
                                <span>{{ $g['label'] }}</span>
                                <span><span class="font-monospace small text-muted me-2">{{ $g['code'] }}</span>
                                    <span class="badge bg-secondary state">Not scanned</span></span>
                            </li>
                        @endforeach
                    </ul>
                    <div id="hidden"></div>

                    @if ($in)
                        <div class="mb-4">
                            <label class="form-label" for="phone">Owner's mobile number <span class="text-muted">(optional)</span></label>
                            <input type="text" name="phone" id="phone" value="{{ old('phone', $d->employee->phone) }}"
                                   class="form-control @error('phone') is-invalid @enderror" placeholder="0772 123456">
                            <div class="form-text">The check-out code is sent to this number. Leave it as it is if it is already filled in.</div>
                            @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    @else
                        <div class="alert alert-info small">Gadgets of this staff member that are not scanned here stay marked inside.</div>
                    @endif

                    <button type="submit" class="btn btn-{{ $in ? 'success' : 'warning' }} btn-lg w-100" id="submit-btn" disabled>
                        Complete {{ $in ? 'check-in' : 'check-out' }}
                    </button>
                </form>
                @endunless
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    (function () {
        const expected = @json($expected->pluck('code'));
        const scanned = new Set();
        const input = document.getElementById('scan');
        if (!input) { return; }
        const err = document.getElementById('scan-error');
        const hidden = document.getElementById('hidden');
        const btn = document.getElementById('submit-btn');

        function refresh() { btn.disabled = scanned.size === 0; }

        function add() {
            const code = input.value.trim().toUpperCase();
            input.value = '';
            err.classList.add('d-none');
            if (!code) { return; }

            if (!expected.includes(code)) {
                err.textContent = code + ' is not one of the gadgets in this request.';
                err.classList.remove('d-none');
                return;
            }
            if (scanned.has(code)) { return; }

            scanned.add(code);
            const h = document.createElement('input');
            h.type = 'hidden'; h.name = 'codes[]'; h.value = code;
            hidden.appendChild(h);

            const row = document.querySelector('#gadgets li[data-code="' + code + '"]');
            row.classList.add('list-group-item-success');
            const s = row.querySelector('.state');
            s.className = 'badge bg-success state';
            s.textContent = 'Scanned';
            refresh();
        }

        input.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') { e.preventDefault(); add(); }
        });
        document.getElementById('scan-add').addEventListener('click', add);
        input.focus();
    })();
</script>
@endsection