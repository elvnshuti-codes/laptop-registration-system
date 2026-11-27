@extends('layouts.app')

@section('title', 'Staff VIPs at Entry')

@section('content')
<div class="row justify-content-center">
    <div class="col-xl-10">

        <div class="mb-3">
            <h3 class="mb-0">Staff VIPs</h3>
            <div class="text-muted">Scan the VIP pass, or type the code, name or staff ID. One click checks the VIP in or out with all registered devices.</div>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <form method="GET" action="{{ route('entry.vips.index') }}" class="mb-4">
            <div class="input-group input-group-lg">
                <input type="text" id="vip_q" name="q" class="form-control" value="{{ $q }}"
                       placeholder="Scan the pass (UNBS-VIP-...) or type a name" autocomplete="off" autofocus>
                <button class="btn btn-primary" type="submit">Find</button>
                @if ($q !== '')
                    <a href="{{ route('entry.vips.index') }}" class="btn btn-outline-secondary">Clear</a>
                @endif
            </div>
        </form>

        <div class="row g-3">
            @forelse ($vips as $vip)
                @php $entry = $open->get($vip->id); @endphp
                <div class="col-12">
                    <div class="card shadow-sm border-0 {{ $entry ? 'border-start border-success border-4' : '' }}">
                        <div class="card-body">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                                <div>
                                    <div class="fs-5 fw-bold">{{ $vip->name }}</div>
                                    <div class="small text-muted">
                                        {{ $vip->position ?: $vip->department }} &middot; {{ $vip->employee_id_number }}
                                        &middot; <span class="font-monospace">{{ $vip->vip_code }}</span>
                                    </div>

                                    <div class="mt-2">
                                        @if ($entry)
                                            <span class="badge text-bg-success">Checked in {{ $entry->checked_in_at->format('d M, H:i') }}</span>
                                            @if ($entry->location !== 'entry')
                                                <span class="badge text-bg-info">at {{ ucfirst($entry->location) }}</span>
                                            @endif
                                        @else
                                            <span class="badge text-bg-secondary">Outside</span>
                                        @endif
                                    </div>

                                    <div class="mt-2">
                                        <div class="small text-uppercase text-muted">Devices ({{ $vip->devices->count() }})</div>
                                        @forelse ($vip->devices as $device)
                                            <div class="small">{{ $loop->iteration }}. {{ $device->label() }}</div>
                                        @empty
                                            <div class="small text-danger">None registered. Register the devices before check-in.</div>
                                        @endforelse
                                    </div>
                                </div>

                                <div>
                                    @if ($entry && $entry->location === 'entry')
                                        <form method="POST" action="{{ route('entry.vips.check-out', $vip) }}">
                                            @csrf
                                            <button class="btn btn-danger btn-lg px-5" type="submit">Check out</button>
                                        </form>
                                    @elseif ($entry)
                                        <button class="btn btn-secondary btn-lg px-5" type="button" disabled>Check out at {{ ucfirst($entry->location) }}</button>
                                    @else
                                        <form method="POST" action="{{ route('entry.vips.check-in', $vip) }}">
                                            @csrf
                                            <button class="btn btn-success btn-lg px-5" type="submit" @disabled($vip->devices->isEmpty())>Check in</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="alert alert-light border">No VIP found. Ask Admin if the staff member should be a VIP.</div>
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection