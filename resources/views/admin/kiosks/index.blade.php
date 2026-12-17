@extends('layouts.app')

@section('title', 'Kiosks')

@section('content')
@php $labels = \App\Support\GuardAccess::CHECKPOINTS; @endphp
<div class="row justify-content-center">
<div class="col-lg-7">
    <div class="mb-3">
        <h3 class="mb-0">Kiosks</h3>
        <div class="text-muted">Set this browser up for one checkpoint</div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body p-4">
            <p>
                @if ($current)
                    This browser is the kiosk for <strong>{{ $labels[$current] }}</strong>.
                @else
                    This browser is <strong>not</strong> set up as a kiosk.
                @endif
            </p>
            <p class="small text-muted">
                On a kiosk, a security guard can sign in only if they are clocked in and deployed at that checkpoint.
                The setting is kept in this browser: if its site data is cleared, set it again.
                Administrators and supervisors are never limited by it.
            </p>

            <form method="POST" action="{{ route('admin.kiosks.set') }}" class="d-grid gap-2 mb-3">
                @csrf
                @foreach ($labels as $key => $label)
                    <button name="checkpoint" value="{{ $key }}" class="btn btn-lg {{ $current === $key ? 'btn-success' : 'btn-outline-primary' }}">
                        {{ $current === $key ? 'This browser: ' : 'Set this browser as the kiosk for ' }}{{ $label }}
                    </button>
                @endforeach
            </form>

            @if ($current)
                <form method="POST" action="{{ route('admin.kiosks.clear') }}">
                    @csrf
                    <button class="btn btn-outline-danger">Remove the kiosk setting from this browser</button>
                </form>
            @endif
        </div>
    </div>
</div>
</div>
@endsection