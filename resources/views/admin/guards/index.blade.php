@extends('layouts.app')

@section('title', 'Guard register')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h3 class="mb-0">Guard register</h3>
        <div class="text-muted">Security officers and their cards</div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.guards.units') }}" class="btn btn-outline-primary">Units</a>
        <a href="{{ route('admin.guards.setup') }}" class="btn btn-outline-primary">Guard setup</a>
        <a href="{{ route('admin.guards.cards') }}" class="btn btn-primary" target="_blank">Print all cards</a>
    </div>
</div>

@if ($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif

<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white fw-semibold">Add an officer</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.guards.store') }}">
                    @csrf
                    <div class="row g-2">
                        <div class="col-md-2">
                            <label class="form-label small mb-1">S/No</label>
                            <input type="number" name="serial_no" min="1" value="{{ old('serial_no') }}" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small mb-1">Guard number</label>
                            <input type="text" name="guard_number" maxlength="60" value="{{ old('guard_number') }}" class="form-control text-uppercase" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small mb-1">Unit</label>
                            <select name="guard_unit_id" class="form-select" required>
                                <option value="">Choose the unit</option>
                                @foreach ($units as $unit)
                                    <option value="{{ $unit->id }}" @selected(old('guard_unit_id') == $unit->id)>{{ $unit->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small mb-1">Rank <span class="text-muted">(police)</span></label>
                            <input type="text" name="rank_title" maxlength="40" value="{{ old('rank_title') }}" class="form-control text-uppercase" placeholder="PC">
                        </div>
                        <div class="col-md-9">
                            <label class="form-label small mb-1">Full name</label>
                            <input type="text" name="full_name" maxlength="150" value="{{ old('full_name') }}" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small mb-1">Phone <span class="text-muted">(optional, asked again at clock-in)</span></label>
                            <input type="text" name="phone" maxlength="20" value="{{ old('phone') }}" class="form-control">
                        </div>
                        <div class="col-md-6 d-flex align-items-end">
                            <button class="btn btn-success">Register officer</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white fw-semibold">Import a list</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.guards.import') }}" enctype="multipart/form-data">
                    @csrf
                    <p class="small text-muted mb-2">
                        A CSV file with the headings <strong>S/No, Guard Nbr, Rank, Full Names</strong> (Rank is only for police and may be left out).
                        Guards already registered are updated, never duplicated. Keep the file outside the project folder.
                    </p>
                    <select name="guard_unit_id" class="form-select mb-2" required>
                        <option value="">Unit this list belongs to</option>
                        @foreach ($units as $unit)
                            <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                        @endforeach
                    </select>
                    <input type="file" name="file" accept=".csv,text/csv" class="form-control mb-2" required>
                    <button class="btn btn-primary">Import</button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-header bg-white d-flex justify-content-between align-items-center gap-2">
        <span class="fw-semibold">Officers ({{ $guards->total() }})</span>
        <form method="GET" class="d-flex gap-2">
            <select name="unit" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">All units</option>
                @foreach ($units as $unit)
                    <option value="{{ $unit->id }}" @selected($unitId == $unit->id)>{{ $unit->name }}</option>
                @endforeach
            </select>
            <input type="search" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Search name or guard number">
            <button class="btn btn-sm btn-outline-primary">Search</button>
        </form>
    </div>

    <form method="GET" action="{{ route('admin.guards.cards') }}" target="_blank">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width:2.5rem"><input type="checkbox" class="form-check-input" id="all"></th>
                        <th>S/No</th>
                        <th>Guard number</th>
                        <th>Full name</th>
                        <th>Unit</th>
                        <th>Status</th>
                        <th>Login</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($guards as $guard)
                        <tr class="{{ $guard->is_active ? '' : 'table-secondary' }}">
                            <td><input type="checkbox" class="form-check-input pick" name="ids[]" value="{{ $guard->id }}"></td>
                            <td>{{ $guard->serial_label }}</td>
                            <td class="font-monospace">{{ $guard->guard_number }}</td>
                            <td>{{ $guard->display_name }}</td>
                            <td>
                                @if ($guard->unit)
                                    <span class="badge {{ $guard->unit->is_police ? 'bg-primary' : 'bg-dark' }}">{{ $guard->unit->label ?: $guard->unit->name }}</span>
                                    @if ($guard->unit->label)<div class="small text-muted">{{ $guard->unit->name }}</div>@endif
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $guard->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $guard->is_active ? 'Active' : 'Off' }}</span>
                            </td>
                            <td class="small">
                                @if ($guard->user)
                                    <span class="badge bg-info text-dark">Has login</span>
                                    <div class="text-muted">{{ $guard->user->email }}</div>
                                @else
                                    <span class="text-muted">No login</span>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.guards.cards', ['ids' => [$guard->id]]) }}" target="_blank" class="btn btn-sm btn-outline-primary">Card</a>
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#edit-{{ $guard->id }}">Edit</button>
                                @unless ($guard->user)
                                    <button type="button" class="btn btn-sm btn-outline-success" data-bs-toggle="collapse" data-bs-target="#login-{{ $guard->id }}">Create login</button>
                                @endunless
                                <button type="submit" form="reissue-{{ $guard->id }}" class="btn btn-sm btn-outline-warning" onclick="return confirm('Issue a new card? The old card stops working immediately.')">New card</button>
                                <button type="submit" form="toggle-{{ $guard->id }}" class="btn btn-sm btn-outline-danger">{{ $guard->is_active ? 'Switch off' : 'Switch on' }}</button>
                            </td>
                        </tr>
                        <tr class="collapse" id="edit-{{ $guard->id }}">
                            <td></td>
                            <td colspan="7">
                                <div class="row g-2 py-2">
                                    <div class="col-md-1"><input form="upd-{{ $guard->id }}" type="number" name="serial_no" value="{{ $guard->serial_no }}" class="form-control form-control-sm" placeholder="S/No"></div>
                                    <div class="col-md-2"><input form="upd-{{ $guard->id }}" type="text" name="guard_number" value="{{ $guard->guard_number }}" class="form-control form-control-sm text-uppercase" required></div>
                                    <div class="col-md-3">
                                        <select form="upd-{{ $guard->id }}" name="guard_unit_id" class="form-select form-select-sm" required>
                                            @foreach ($units as $unit)
                                                <option value="{{ $unit->id }}" @selected($guard->guard_unit_id == $unit->id)>{{ $unit->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-1"><input form="upd-{{ $guard->id }}" type="text" name="rank_title" value="{{ $guard->rank_title }}" class="form-control form-control-sm text-uppercase" placeholder="Rank"></div>
                                    <div class="col-md-3"><input form="upd-{{ $guard->id }}" type="text" name="full_name" value="{{ $guard->full_name }}" class="form-control form-control-sm" required></div>
                                    <div class="col-md-1"><input form="upd-{{ $guard->id }}" type="text" name="phone" value="{{ $guard->phone }}" class="form-control form-control-sm" placeholder="Phone"></div>
                                    <div class="col-md-1"><button type="submit" form="upd-{{ $guard->id }}" class="btn btn-sm btn-primary">Save</button></div>
                                </div>
                            </td>
                        </tr>
                        @unless ($guard->user)
                            <tr class="collapse" id="login-{{ $guard->id }}">
                                <td></td>
                                <td colspan="7">
                                    <div class="row g-2 py-2">
                                        <div class="col-md-5"><input form="mk-{{ $guard->id }}" type="email" name="email" class="form-control form-control-sm" placeholder="Login email" required></div>
                                        <div class="col-md-4"><input form="mk-{{ $guard->id }}" type="text" name="password" minlength="8" class="form-control form-control-sm" placeholder="Temporary password (8+ characters)" required></div>
                                        <div class="col-md-3"><button type="submit" form="mk-{{ $guard->id }}" class="btn btn-sm btn-primary">Create login</button></div>
                                    </div>
                                </td>
                            </tr>
                        @endunless
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">No officers yet. Add one above or import a list.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white d-flex justify-content-between align-items-center">
            <button class="btn btn-sm btn-primary">Print the ticked cards</button>
            <div>{{ $guards->links('pagination::bootstrap-5') }}</div>
        </div>
    </form>
</div>

{{-- The edit and switch forms sit outside the cards form: forms cannot be nested. --}}
@foreach ($guards as $guard)
    <form id="upd-{{ $guard->id }}" method="POST" action="{{ route('admin.guards.update', $guard) }}">@csrf @method('PUT')</form>
    <form id="toggle-{{ $guard->id }}" method="POST" action="{{ route('admin.guards.toggle', $guard) }}">@csrf</form>
    <form id="mk-{{ $guard->id }}" method="POST" action="{{ route('admin.guards.login', $guard) }}">@csrf</form>
    <form id="reissue-{{ $guard->id }}" method="POST" action="{{ route('admin.guards.reissue', $guard) }}">@csrf</form>
@endforeach
@endsection

@section('scripts')
<script>
    document.getElementById('all').addEventListener('change', function () {
        document.querySelectorAll('.pick').forEach(function (box) { box.checked = this.checked; }, this);
    });
</script>
@endsection