@extends('layouts.app')

@section('title', 'Guard setup')

@section('content')
@php
    // One small editor per list. Rows are edited in place; the buttons sit in the last cell.
    $lists = [
        'posts' => ['title' => 'Where guards are deployed', 'hint' => 'Group by area. Link a place to a kiosk checkpoint so a guard deployed there can sign in at that checkpoint.', 'rows' => $posts],
        'equipment' => ['title' => 'Weapons and tools', 'hint' => 'A firearm asks for the number and seal numbers. Other items ask for the number and a note.', 'rows' => $equipment],
        'shifts' => ['title' => 'Shifts', 'hint' => 'Day, night, weekend and so on.', 'rows' => $shifts],
    ];
@endphp

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h3 class="mb-0">Guard setup</h3>
        <div class="text-muted">The lists the guard desk chooses from at clock-in</div>
    </div>
    <a href="{{ route('admin.guards.index') }}" class="btn btn-outline-primary">Guard register</a>
</div>

@if ($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif

<div class="row g-4">
@foreach ($lists as $kind => $list)
    <div class="col-lg-4">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0">{{ $list['title'] }}</h5>
                <div class="small text-muted">{{ $list['hint'] }}</div>
            </div>
            <div class="card-body p-0">
                <table class="table align-middle mb-0">
                    <tbody>
                        @forelse ($list['rows'] as $row)
                            <tr class="{{ $row->is_active ? '' : 'table-secondary' }}">
                                <td>
                                    @if ($kind === 'posts')
                                        <input form="u-{{ $kind }}-{{ $row->id }}" type="text" name="area" value="{{ $row->area }}" maxlength="80"
                                               class="form-control form-control-sm mb-1" placeholder="Area (e.g. Standard House)">
                                    @endif
                                    @if ($kind === 'posts')
                                        <select form="u-{{ $kind }}-{{ $row->id }}" name="checkpoint" class="form-select form-select-sm mt-1">
                                            <option value="">No kiosk checkpoint</option>
                                            @foreach (\App\Support\GuardAccess::CHECKPOINTS as $key => $label)
                                                <option value="{{ $key }}" @selected($row->checkpoint === $key)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    @endif
                                    <input form="u-{{ $kind }}-{{ $row->id }}" type="text" name="name" value="{{ $row->name }}" maxlength="80"
                                           class="form-control form-control-sm" required>
                                    @if ($kind === 'equipment')
                                        <div class="form-check mt-1">
                                            <input form="u-{{ $kind }}-{{ $row->id }}" class="form-check-input" type="checkbox" name="is_firearm" value="1"
                                                   id="fa-{{ $row->id }}" @checked($row->is_firearm)>
                                            <label class="form-check-label small" for="fa-{{ $row->id }}">Firearm (asks for seal numbers)</label>
                                        </div>
                                    @endif
                                    @unless ($row->is_active) <div class="small text-muted mt-1">Hidden from the lists</div> @endunless
                                </td>
                                <td class="text-end text-nowrap">
                                    <form id="u-{{ $kind }}-{{ $row->id }}" method="POST" action="{{ route('admin.guards.setup.update', [$kind, $row->id]) }}" class="d-inline">
                                        @csrf @method('PUT')
                                        <button class="btn btn-sm btn-primary">Save</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.guards.setup.toggle', [$kind, $row->id]) }}" class="d-inline">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-secondary">{{ $row->is_active ? 'Hide' : 'Show' }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.guards.setup.destroy', [$kind, $row->id]) }}" class="d-inline"
                                          onsubmit="return confirm('Delete {{ addslashes($row->name) }}?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td class="text-muted p-3">Nothing here yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white">
                <form method="POST" action="{{ route('admin.guards.setup.store', $kind) }}">
                    @csrf
                    @if ($kind === 'posts')
                        <input type="text" name="area" maxlength="80" class="form-control form-control-sm mb-2" placeholder="Area (e.g. Standard House)">
                    @endif
                    @if ($kind === 'posts')
                        <select name="checkpoint" class="form-select form-select-sm mb-2">
                            <option value="">No kiosk checkpoint</option>
                            @foreach (\App\Support\GuardAccess::CHECKPOINTS as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    @endif
                    <div class="input-group input-group-sm">
                        <input type="text" name="name" maxlength="80" class="form-control" placeholder="Add a new one" required>
                        <button class="btn btn-success">Add</button>
                    </div>
                    @if ($kind === 'equipment')
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" name="is_firearm" value="1" id="new-firearm">
                            <label class="form-check-label small" for="new-firearm">Firearm (asks for seal numbers)</label>
                        </div>
                    @endif
                </form>
            </div>
        </div>
    </div>
@endforeach
</div>
@endsection