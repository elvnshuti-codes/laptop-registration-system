@extends('layouts.app')

@section('title', 'Staff VIPs')

@section('content')
<div class="row justify-content-center">
    <div class="col-xl-10">

        <div class="mb-3">
            <h3 class="mb-0">Staff VIPs</h3>
            <div class="text-muted">The Executive Director, directors and anyone you choose. A VIP gets one permanent pass code and checks in with all registered devices in one click at Entry.</div>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white fw-semibold">Add a VIP</div>
            <div class="card-body">
                <form method="GET" action="{{ route('admin.vips.index') }}">
                    <div class="input-group">
                        <input type="text" name="q" class="form-control" value="{{ $q }}" placeholder="Search staff by name or staff ID">
                        <button class="btn btn-primary" type="submit">Search</button>
                    </div>
                </form>

                @if ($q !== '')
                    <div class="list-group mt-3">
                        @forelse ($results as $employee)
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="fw-semibold">{{ $employee->name }}</span>
                                    <span class="text-muted small font-monospace">{{ $employee->employee_id_number }}</span>
                                    <span class="text-muted small">&middot; {{ $employee->position ?: $employee->department }}</span>
                                </div>
                                <form method="POST" action="{{ route('admin.vips.mark', $employee) }}">
                                    @csrf
                                    <button class="btn btn-sm btn-success" type="submit">Make VIP</button>
                                </form>
                            </div>
                        @empty
                            <div class="list-group-item text-muted">No matching staff member who is not already a VIP.</div>
                        @endforelse
                    </div>
                @endif
            </div>
        </div>

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white fw-semibold">VIPs ({{ $vips->count() }})</div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Name</th><th>Pass code</th><th>Devices</th><th>Status</th><th class="text-end">Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($vips as $vip)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $vip->name }}</div>
                                    <div class="small text-muted">{{ $vip->position ?: $vip->department }} &middot; {{ $vip->employee_id_number }}</div>
                                </td>
                                <td class="font-monospace">{{ $vip->vip_code }}</td>
                                <td>
                                    {{ $vip->device_count }}
                                    @if (! $vip->device_count)
                                        <span class="badge text-bg-warning">none registered</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($vip->is_active)
                                        <span class="badge text-bg-success">Active</span>
                                    @else
                                        <span class="badge text-bg-secondary">Inactive staff</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('admin.vips.pass', $vip) }}" class="btn btn-sm btn-outline-primary" target="_blank">Print pass</a>
                                    <form method="POST" action="{{ route('admin.vips.remove', $vip) }}" class="d-inline"
                                          onsubmit="return confirm('Remove {{ $vip->name }} as a VIP?');">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-muted text-center py-4">No VIPs yet. Search above to add one.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if ($autoClosed->isNotEmpty())
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white fw-semibold">VIP entries closed automatically</div>
                <div class="card-body">
                    <div class="small text-muted mb-2">A VIP is never refused. When an old entry was never checked out, it is closed so the new check-in can go ahead. Review these.</div>
                    @foreach ($autoClosed as $row)
                        <div class="small">
                            <strong>{{ $row->employee->name }}</strong>
                            &middot; checked in {{ $row->checked_in_at->format('d M Y, H:i') }}
                            &middot; closed {{ $row->checked_out_at->format('d M Y, H:i') }}
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>
@endsection