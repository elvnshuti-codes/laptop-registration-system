@extends('layouts.app')

@section('title', 'Visitor Check-Out')

@section('content')
<div class="card shadow-sm border-0 mb-4">
    <div class="card-body p-4">
        <h5>Scan the visitor's ticket</h5>
        <form method="GET" action="{{ route($cp . '.lookup') }}">
            <div class="input-group input-group-lg">
                <input type="text" name="code" value="{{ old('code') }}"
                       class="form-control @error('code') is-invalid @enderror"
                       placeholder="Scan or type visit code" autocomplete="off" autofocus required>
                <button type="submit" class="btn btn-danger">Find visitor</button>
                @error('code') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-header bg-primary text-white py-3 d-flex justify-content-between align-items-center">
        <div>
            <h4 class="mb-0">Visitors On Site</h4>
            <small class="opacity-75">{{ $rig ? 'Rig checkpoint' : 'Checkpoint 1 · Main Gate' }} &middot; check-out</small>
        </div>
        <span class="badge bg-light text-dark fs-6">{{ $visits->count() }} onsite</span>
    </div>

    <div class="card-body p-4">
        @if ($visits->isEmpty())
            <p class="text-muted mb-0">No visitors are currently on site.</p>
        @else
            <div class="table-responsive">
                <table id="onsite" class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Visit Code</th>
                            <th>Name</th>
                            <th>Card No.</th>
                            <th>Checked In</th>
                            <th>Devices</th>
                            <th>Stage</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($visits as $visit)
                            @php
                                $stage = $visit->stage();
                                $ready = (bool) $visit->entry_cleared_at;
                                $badge = match ($stage) {
                                    'Cleared at Entry' => 'bg-success',
                                    'Served' => 'bg-primary',
                                    'At Reception' => 'bg-info text-dark',
                                    default => 'bg-secondary',
                                };
                            @endphp
                            <tr>
                                <td class="font-monospace fw-semibold">{{ $visit->visit_code }}</td>
                                <td>{{ $visit->name }}</td>
                                <td>{{ $visit->visitor_card_number }}</td>
                                <td>{{ \Carbon\Carbon::parse($visit->gate_checked_in_at)->format('d M, H:i') }}</td>
                                <td>
                                    @if ($visit->devices_on_site > 0)
                                        <span class="badge bg-warning text-dark">{{ $visit->devices_on_site }} still in</span>
                                    @else
                                        <span class="text-muted">&mdash;</span>
                                    @endif
                                </td>
                                <td><span class="badge {{ $badge }}">{{ $stage }}</span></td>
                                <td class="text-end">
                                    <a href="{{ route($cp . '.show', $visit) }}"
                                       class="btn btn-sm btn-danger @unless ($ready) disabled @endunless"
                                       @unless ($ready) aria-disabled="true" tabindex="-1" title="Not cleared at Entry yet" @endunless>
                                        Check Out
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection

@section('scripts')
<script>
    $(function () {
        if ($('#onsite').length) {
            $('#onsite').DataTable({ order: [[3, 'asc']], pageLength: 25 });
        }
    });
</script>
@endsection