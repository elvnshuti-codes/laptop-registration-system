@extends('layouts.app')

@section('title', 'Delegated gadgets')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end mb-3">
    <div>
        <h3 class="mb-0">Delegated gadget requests</h3>
        <div class="text-muted">Staff who asked someone else to check their gadgets in or out</div>
    </div>
</div>

@if (session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
@if ($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif

<ul class="nav nav-pills mb-3">
    @foreach (\App\Http\Controllers\DelegationAdminController::TABS as $key => $label)
        <li class="nav-item">
            <a class="nav-link {{ $tab === $key ? 'active' : '' }}" href="{{ route('admin.delegations.index', ['tab' => $key, 'q' => $q]) }}">
                {{ $label }} <span class="badge bg-light text-dark">{{ $counts[$key] }}</span>
            </a>
        </li>
    @endforeach
</ul>

<form method="GET" class="row g-2 mb-3">
    <input type="hidden" name="tab" value="{{ $tab }}">
    <div class="col-md-6">
        <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Search owner, employee ID, code, delegate or delegate's ID">
    </div>
    <div class="col-auto"><button class="btn btn-primary">Search</button></div>
    @if ($q !== '')<div class="col-auto"><a class="btn btn-outline-secondary" href="{{ route('admin.delegations.index', ['tab' => $tab]) }}">Clear</a></div>@endif
</form>

<div class="card shadow-sm border-0">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Code</th><th>Owner</th><th>What</th><th>Delegate</th><th>Status</th><th>Kept until</th><th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($requests as $r)
                    @php
                        $isStaff = $r->delegate_type === 'staff';
                        $name = $isStaff ? ($r->delegateEmployee?->name ?? $r->delegate_name) : $r->delegate_name;
                        $idText = $isStaff ? $r->delegateEmployee?->employee_id_number : $r->delegate_id_number;
                        $label = $r->statusLabel();
                        $badge = ['Waiting' => 'bg-primary', 'Used' => 'bg-success', 'Expired' => 'bg-secondary', 'Cancelled' => 'bg-danger'][$label] ?? 'bg-light text-dark';
                    @endphp
                    <tr>
                        <td class="font-monospace fw-semibold">{{ $r->code }}</td>
                        <td>
                            {{ $r->employee->name }}
                            <div class="small text-muted"><span class="font-monospace">{{ $r->employee->employee_id_number }}</span></div>
                            <div class="small text-muted">Asked {{ $r->created_at->format('d M H:i') }} &middot; {{ $r->requested_ip }}</div>
                        </td>
                        <td>
                            <span class="badge {{ $r->direction === 'in' ? 'bg-success' : 'bg-warning text-dark' }}">{{ $r->directionLabel() }}</span>
                            <div class="small">{{ $r->devices->map(fn ($row) => $row->device->label())->implode('; ') }}</div>
                        </td>
                        <td>
                            {{ $name }}
                            <div class="small text-muted">
                                {{ $isStaff ? 'UNBS staff' : ($r->delegate_id_type ?: 'ID') }}:
                                @if ($idText) <span class="font-monospace">{{ $idText }}</span>
                                @else <em>details removed</em> @endif
                            </div>
                            @if ($r->delegate_phone) <div class="small text-muted">{{ $r->delegate_phone }}</div> @endif
                        </td>
                        <td>
                            <span class="badge {{ $badge }}">{{ $label }}</span>
                            @if ($r->status === 'used')
                                <div class="small text-muted">{{ $r->used_at?->format('d M H:i') }} &middot; {{ $r->usedBy?->name }}</div>
                            @elseif ($r->status === 'cancelled')
                                <div class="small text-muted">{{ $r->cancelled_at?->format('d M H:i') }}</div>
                            @else
                                <div class="small text-muted">until {{ $r->expires_at->format('d M H:i') }}</div>
                            @endif
                        </td>
                        <td class="small">
                            {{ $r->retain_until?->format('d M Y') }}
                            <form method="POST" action="{{ route('admin.delegations.extend', $r) }}" class="d-flex gap-1 mt-1">
                                @csrf
                                <select name="years" class="form-select form-select-sm" style="width:auto">
                                    <option value="1">+1 yr</option><option value="2">+2 yrs</option><option value="5">+5 yrs</option>
                                </select>
                                <button class="btn btn-sm btn-outline-secondary">Keep longer</button>
                            </form>
                        </td>
                        <td class="text-end">
                            @if ($r->isWaiting())
                                <form method="POST" action="{{ route('admin.delegations.cancel', $r) }}"
                                      onsubmit="return confirm('Cancel request {{ $r->code }}? The code will stop working.');">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-danger">Cancel</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Nothing here.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $requests->links() }}</div>
@endsection