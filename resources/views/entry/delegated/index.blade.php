@extends('layouts.app')

@section('title', 'Delegated gadgets')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="mb-3">
            <a href="{{ url('/entry') }}" class="text-decoration-none">&larr; Entry checkpoint</a>
            <h3 class="mb-0 mt-1">Delegated gadgets</h3>
            <div class="text-muted">Someone brings or collects a staff member's gadgets for them</div>
        </div>

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body p-4">
                <p class="text-muted mb-3">Ask for the delegation code (like <span class="font-monospace">K482M</span>) and type it here.</p>

                <form method="GET" action="{{ route('entry.delegated.index') }}">
                    <div class="input-group input-group-lg">
                        <input type="text" name="code" id="code" maxlength="10" autofocus autocomplete="off"
                               class="form-control text-uppercase font-monospace @error('code') is-invalid @enderror"
                               placeholder="Delegation code" required>
                        <button type="submit" class="btn btn-primary">Find request</button>
                        @error('code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </form>
            </div>
        </div>

        <div class="text-muted small">
            {{ $waiting }} request(s) waiting. For safety the requests are not listed: the person must give the code.
        </div>
    </div>
</div>
@endsection