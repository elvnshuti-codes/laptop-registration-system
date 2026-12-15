@extends('layouts.app')

@section('content')

    <h1>Edit User</h1>

    <form action="{{ route('users.update', $user) }}" method="POST" style="max-width: 500px;">
        @csrf
        @method('PUT')

        <div class="mb-3">
            <label class="form-label">Name</label>
            <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $user->name) }}">
            @error('name')
                <div class="text-danger">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $user->email) }}">
            @error('email')
                <div class="text-danger">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label class="form-label">Roles <span class="text-muted">(tick one or more)</span></label>
            <div class="border rounded p-2 bg-white @error('roles') border-danger @enderror">
                @php $chosen = old('roles', $user->roles->pluck('name')->all()); @endphp
                @foreach ($roles as $role)
                    <div class="form-check">
                        <input class="form-check-input role-box" type="checkbox" name="roles[]" value="{{ $role->name }}"
                               id="role-{{ $role->id }}" @checked(in_array($role->name, $chosen, true))>
                        <label class="form-check-label" for="role-{{ $role->id }}">{{ $role->name }}</label>
                    </div>
                @endforeach
            </div>
            @error('roles')
                <div class="text-danger">{{ $message }}</div>
            @enderror
            <div class="form-text">A person with several roles gets the menus and permissions of all of them.</div>
        </div>

        <div class="mb-3" id="location_wrap">
            <label class="form-label">Location <span class="text-muted">(Entry Officers only)</span></label>
            <select name="location" class="form-select @error('location') is-invalid @enderror">
                <option value="">-- Select a location --</option>
                @foreach (\App\Models\User::LOCATIONS as $location)
                    <option value="{{ $location }}" {{ old('location', $user->location) == $location ? 'selected' : '' }}>{{ $location }}</option>
                @endforeach
            </select>
            @error('location')
                <div class="text-danger">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label class="form-label">Reset Password (leave blank to keep current password)</label>
            <input type="password" name="password" class="form-control @error('password') is-invalid @enderror">
            @error('password')
                <div class="text-danger">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="btn btn-primary">Save Changes</button>
    </form>

@endsection

@section('scripts')
<script>
    // The Location box only matters when Entry Officer is one of the roles.
    const locationWrap = document.getElementById('location_wrap');
    const roleBoxes = document.querySelectorAll('.role-box');
    function toggleLocation() {
        const entry = Array.from(roleBoxes).some(function (box) { return box.checked && box.value === 'Entry Officer'; });
        locationWrap.style.display = entry ? '' : 'none';
    }
    roleBoxes.forEach(function (box) { box.addEventListener('change', toggleLocation); });
    toggleLocation();
</script>
@endsection