@extends('layouts.app')

@section('title', 'Access needed')

@section('content')
@php
    $labels = \App\Support\GuardAccess::CHECKPOINTS;
    $wantedLabel = $wanted ? ($labels[$wanted] ?? $wanted) : null;
@endphp
<div class="row justify-content-center">
<div class="col-lg-7">
    <div class="card shadow-sm border-0">
        <div class="card-body p-4 text-center">

            @if ($reason === 'off')
                <h3 class="mb-2">Your card is switched off</h3>
                <p class="text-muted mb-0">See an administrator.</p>

            @elseif ($reason === 'no_duty')
                <h3 class="mb-2">You are not clocked in</h3>
                <p class="text-muted mb-0">Clock in at the guard desk first, then sign in again. Your deployment decides which checkpoint opens for you.</p>

            @elseif ($reason === 'no_checkpoint')
                <h3 class="mb-2">No checkpoint for your deployment</h3>
                <p class="text-muted mb-0">
                    You are deployed at <strong>{{ $duty?->post?->label() }}</strong>, which is not linked to a kiosk checkpoint.
                    Ask an administrator.
                </p>

            @else
                <h3 class="mb-2">You are not deployed here</h3>
                <p class="fs-5 mb-3">
                    You are deployed at <strong>{{ $duty?->post?->label() }}</strong>, not at <strong>{{ $wantedLabel }}</strong>.
                </p>

                @if ($accessRequest && $accessRequest->status === 'pending')
                    <div class="alert alert-warning">
                        Request sent at {{ $accessRequest->created_at->format('H:i') }}. Waiting for a supervisor or administrator to decide.
                    </div>
                    <a href="{{ request()->fullUrl() }}" class="btn btn-outline-primary">Check again</a>
                @else
                    @if ($accessRequest && $accessRequest->status === 'declined')
                        <div class="alert alert-danger">Your last request was declined{{ $accessRequest->decidedBy ? ' by ' . $accessRequest->decidedBy->name : '' }}.</div>
                    @endif

                    @if ($wanted)
                        <form method="POST" action="{{ route('guardaccess.request') }}" class="text-start mx-auto" style="max-width: 28rem;">
                            @csrf
                            <input type="hidden" name="checkpoint" value="{{ $wanted }}">
                            <label class="form-label">Why do you need to work at {{ $wantedLabel }}? <span class="text-muted">(optional)</span></label>
                            <input type="text" name="reason" maxlength="255" class="form-control mb-3">
                            <button class="btn btn-primary btn-lg w-100">Request access to {{ $wantedLabel }}</button>
                        </form>
                    @endif
                @endif
            @endif

        </div>
    </div>
</div>
</div>
@endsection