@extends('feedback.layout')

@section('title', 'Gadget request')
@section('subtitle', 'Gadget request for staff')
@section('footer', 'This page is for UNBS staff. It does not need a password.')

@section('content')
<h1 class="h4 mb-1">Ask someone to check in or out your gadgets</h1>
<p class="text-muted">If you cannot come to the checkpoint yourself, you can let a colleague or another person do it for you. First we send a code to your UNBS e-mail address to show it is you.</p>

@if (session('done'))
    <div class="alert alert-success">{{ session('done') }}</div>
@endif

@if ($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach ($errors->unique() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST" action="{{ route('delegation.send') }}">
    @csrf
    <label for="employee_id_number" class="form-label fw-semibold">Your employee ID</label>
    <input type="text" id="employee_id_number" name="employee_id_number" class="form-control form-control-lg text-uppercase"
           value="{{ old('employee_id_number') }}" autocomplete="off" autofocus required>
    <div class="form-text mb-3">We will send a 6-digit code to the e-mail address UNBS has on record for you.</div>
    <button type="submit" class="btn btn-lg w-100 text-white" style="background:#084090">Send me a code</button>
</form>
@endsection