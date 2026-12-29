@extends('feedback.layout')

@section('title', 'Enter your code')
@section('subtitle', 'Gadget request for staff')
@section('footer', 'Never share your code with anyone.')

@section('content')
<h1 class="h4 mb-1">Enter the code from your e-mail</h1>
<p class="text-muted">If your employee ID is valid and has an e-mail address on record, a 6-digit code was sent to it. It works for {{ $minutes }} minutes. If nothing arrives, check your spam folder, or ask the IT department.</p>

@if ($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach ($errors->unique() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST" action="{{ route('delegation.verify.check') }}">
    @csrf
    <label for="code" class="form-label fw-semibold">6-digit code</label>
    <input type="text" id="code" name="code" class="form-control form-control-lg text-center fs-2" inputmode="numeric"
           maxlength="12" autocomplete="one-time-code" autofocus required>
    <button type="submit" class="btn btn-lg w-100 text-white mt-3" style="background:#084090">Continue</button>
</form>

<div class="text-center mt-3"><a href="{{ route('delegation.start') }}">Start again, or ask for a new code</a></div>
@endsection