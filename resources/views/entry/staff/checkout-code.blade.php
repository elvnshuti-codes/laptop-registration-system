@extends('layouts.app')

@section('title', 'Check-out code')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-5">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-danger text-white py-3">
                <h4 class="mb-0">Check out: {{ $employee->name }}</h4>
                <small class="opacity-75">
                    <span class="font-monospace">{{ $employee->employee_id_number }}</span> &middot; {{ $employee->department }}
                </small>
            </div>
            <div class="card-body p-4">

                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($entry->code_locked_at)
                    <div class="alert alert-danger mb-0">
                        <strong>Locked.</strong> Five wrong codes were typed for this entry. Ask an Administrator to check {{ $employee->name }} out.
                    </div>
                @else
                    <form method="POST" action="{{ route('entry.staff-out.store', $employee) }}">
                        @csrf
                        <input type="hidden" name="step" value="code">

                        <label for="checkout_code" class="form-label fw-semibold">Ask the staff member for the check-out code</label>
                        <input type="text" id="checkout_code" name="checkout_code" maxlength="6" autocomplete="off" autofocus required
                               class="form-control form-control-lg font-monospace text-uppercase text-center fs-1"
                               placeholder="K482">
                        <div class="form-text mb-3">It is printed on the ticket and was sent to the phone by SMS. {{ $attemptsLeft }} {{ $attemptsLeft === 1 ? 'try' : 'tries' }} left.</div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-danger btn-lg">Continue</button>
                            <a href="{{ route('entry.staff-out.start') }}" class="btn btn-outline-secondary btn-lg">Cancel</a>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection