@extends('layouts.app')

@section('title', 'Guard units')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h3 class="mb-0">Guard units</h3>
        <div class="text-muted">SWATT, the police units, and who handles each one at the guard desk</div>
    </div>
    <a href="{{ route('admin.guards.index') }}" class="btn btn-outline-primary">Guard register</a>
</div>

@if ($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif

<div class="alert alert-info small">
    <strong>How limiting works.</strong> A guard-desk user who is ticked for one or more units sees and handles only the officers of those units
    (the desk, tickets, attendance and access requests). A user who is ticked for no unit handles every unit. Administrators are never limited.
</div>

<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white fw-semibold">Add a unit</div>
    <div class="card-body">
        <form method="POST" action="{{ route('admin.guards.units.store') }}" class="row g-2 align-items-end">
            @csrf
            <div class="col-md-5">
                <label class="form-label small mb-1">Unit name</label>
                <input type="text" name="name" maxlength="80" value="{{ old('name') }}" class="form-control" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">Card label <span class="text-muted">(for police: POLICE)</span></label>
                <input type="text" name="label" maxlength="20" value="{{ old('label') }}" class="form-control text-uppercase">
            </div>
            <div class="col-md-2">
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="is_police" value="1" id="new-police" @checked(old('is_police'))>
                    <label class="form-check-label" for="new-police">Police unit</label>
                </div>
            </div>
            <div class="col-md-2"><button class="btn btn-success w-100">Add unit</button></div>
        </form>
    </div>
</div>

@foreach ($units as $unit)
    <div class="card shadow-sm border-0 mb-3 {{ $unit->is_active ? '' : 'opacity-75' }}">
        <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <span class="fw-semibold fs-5">{{ $unit->name }}</span>
                <span class="badge {{ $unit->is_police ? 'bg-primary' : 'bg-dark' }} ms-2">{{ $unit->is_police ? ($unit->label ?: 'POLICE') : 'Not police' }}</span>
                @unless ($unit->is_active)<span class="badge bg-secondary">Hidden</span>@endunless
                <span class="text-muted small ms-2">{{ $unit->guards_count }} officer(s)</span>
            </div>
            <form method="POST" action="{{ route('admin.guards.units.toggle', $unit) }}">
                @csrf
                <button class="btn btn-sm btn-outline-danger">{{ $unit->is_active ? 'Hide' : 'Show again' }}</button>
            </form>
        </div>
        <div class="card-body">
            <div class="row g-4">
                <div class="col-lg-5">
                    <form method="POST" action="{{ route('admin.guards.units.update', $unit) }}" class="row g-2 align-items-end">
                        @csrf @method('PUT')
                        <div class="col-12">
                            <label class="form-label small mb-1">Unit name</label>
                            <input type="text" name="name" maxlength="80" value="{{ $unit->name }}" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small mb-1">Card label</label>
                            <input type="text" name="label" maxlength="20" value="{{ $unit->label }}" class="form-control form-control-sm text-uppercase">
                        </div>
                        <div class="col-6">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_police" value="1" id="police-{{ $unit->id }}" @checked($unit->is_police)>
                                <label class="form-check-label small" for="police-{{ $unit->id }}">Police unit</label>
                            </div>
                        </div>
                        <div class="col-12"><button class="btn btn-sm btn-primary">Save unit</button></div>
                    </form>
                </div>
                <div class="col-lg-7">
                    <form method="POST" action="{{ route('admin.guards.units.handlers', $unit) }}">
                        @csrf
                        <div class="fw-semibold small mb-1">Handled at the guard desk by</div>
                        <div class="row g-1">
                            @forelse ($candidates as $person)
                                <div class="col-md-6">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="users[]" value="{{ $person->id }}" id="u{{ $unit->id }}-{{ $person->id }}"
                                               @checked($unit->users->contains('id', $person->id))>
                                        <label class="form-check-label small" for="u{{ $unit->id }}-{{ $person->id }}">{{ $person->name }} <span class="text-muted">{{ $person->email }}</span></label>
                                    </div>
                                </div>
                            @empty
                                <div class="text-muted small">No guard-desk users yet. Give someone the Guard Desk Officer or Police Supervisor role on the Users screen.</div>
                            @endforelse
                        </div>
                        <button class="btn btn-sm btn-primary mt-2">Save who handles this unit</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endforeach
@endsection