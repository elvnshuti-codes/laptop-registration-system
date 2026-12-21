@extends('layouts.app')

@section('title', 'Clock in')

@section('content')
<div class="row justify-content-center">
<div class="col-lg-9">

    <div class="card shadow-sm border-0 mb-3">
        <div class="card-body d-flex justify-content-between align-items-center">
            <div>
                <div class="text-muted small">Clocking in</div>
                <h3 class="mb-0">{{ $guard->display_name }}</h3>
                <div class="font-monospace text-muted">{{ $guard->guard_number }}@if ($guard->unit) &middot; {{ $guard->unit->name }}@endif</div>
            </div>
            <span class="badge bg-success fs-6">Card verified</span>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('guarddesk.clockin', $guard) }}" id="clockin-form">
        @csrf

        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white fw-semibold">Deployment</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Where is the officer deployed?</label>
                        <select name="guard_post_id" class="form-select form-select-lg" required>
                            <option value="">Choose...</option>
                            @foreach ($posts as $area => $list)
                                <optgroup label="{{ $area }}">
                                    @foreach ($list as $post)
                                        <option value="{{ $post->id }}" @selected(old('guard_post_id') == $post->id)>{{ $post->name }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Shift</label>
                        <select name="guard_shift_id" class="form-select form-select-lg" required>
                            <option value="">Choose...</option>
                            @foreach ($shifts as $shift)
                                <option value="{{ $shift->id }}" @selected(old('guard_shift_id') == $shift->id)>{{ $shift->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Phone number</label>
                        <input type="text" name="phone" value="{{ old('phone', $phone) }}" class="form-control form-control-lg" placeholder="0772 123 456" required>
                    </div>
                </div>
                <div class="form-text mt-2">The clock-out code is printed on the ticket and sent to this number by SMS.</div>
            </div>
        </div>

        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white fw-semibold">Weapons and tools issued</div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <tbody>
                        @foreach ($equipment as $item)
                            <tr>
                                <td style="width:3.5rem">
                                    <input type="checkbox" class="form-check-input item-on" style="width:1.6rem;height:1.6rem"
                                           name="items[{{ $item->id }}][on]" value="1" id="eq-{{ $item->id }}"
                                           @checked(old("items.{$item->id}.on"))>
                                </td>
                                <td>
                                    <label for="eq-{{ $item->id }}" class="fw-semibold fs-5 mb-0">{{ $item->name }}</label>
                                    @if ($item->is_firearm)
                                        <span class="badge bg-danger">Firearm</span>
                                    @endif
                                </td>
                                <td style="width:8rem">
                                    <input type="number" class="form-control item-field" min="1" max="99"
                                           name="items[{{ $item->id }}][quantity]" value="{{ old("items.{$item->id}.quantity", 1) }}"
                                           placeholder="How many">
                                </td>
                                <td>
                                    @if ($item->is_firearm)
                                        <input type="text" class="form-control item-field" name="items[{{ $item->id }}][seals]"
                                               value="{{ old("items.{$item->id}.seals") }}"
                                               placeholder="Seal number(s), one per gun, separated by commas">
                                    @else
                                        <input type="text" class="form-control item-field" name="items[{{ $item->id }}][note]" maxlength="255"
                                               value="{{ old("items.{$item->id}.note") }}" placeholder="Note (optional)">
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="card-body border-top">
                <div class="fw-semibold mb-2">Other weapons or tools, not in the list above</div>
                @for ($i = 0; $i < 3; $i++)
                    <div class="row g-2 mb-2">
                        <div class="col-md-5">
                            <input type="text" class="form-control" name="other[{{ $i }}][name]" maxlength="80"
                                   value="{{ old("other.{$i}.name") }}" placeholder="Name of the weapon or tool">
                        </div>
                        <div class="col-md-2">
                            <input type="number" class="form-control" min="1" max="99" name="other[{{ $i }}][quantity]"
                                   value="{{ old("other.{$i}.quantity", 1) }}" placeholder="How many">
                        </div>
                        <div class="col-md-5">
                            <input type="text" class="form-control" name="other[{{ $i }}][note]" maxlength="255"
                                   value="{{ old("other.{$i}.note") }}" placeholder="Note (optional)">
                        </div>
                    </div>
                @endfor
                <div class="form-text">Leave the name empty for rows you do not need.</div>
            </div>
            <div class="card-footer bg-white small text-muted">Tick only what the officer is taking. Nothing ticked means deployed without weapons or tools.</div>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-success btn-lg" id="go">Clock in and print ticket</button>
            <a href="{{ route('guarddesk.index') }}" class="btn btn-outline-secondary btn-lg">Cancel</a>
        </div>
    </form>
</div>
</div>
@endsection

@section('scripts')
<script>
    // Quantity, seals and note are only used for ticked items.
    document.querySelectorAll('.item-on').forEach(function (box) {
        var row = box.closest('tr');
        function sync() {
            row.querySelectorAll('.item-field').forEach(function (f) { f.disabled = !box.checked; });
        }
        box.addEventListener('change', sync);
        sync();
    });

    // One click only, so a double tap cannot clock in twice.
    document.getElementById('clockin-form').addEventListener('submit', function () {
        var go = document.getElementById('go');
        go.disabled = true;
        go.textContent = 'Saving...';
    });
</script>
@endsection