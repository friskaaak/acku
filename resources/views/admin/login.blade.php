@extends('admin.layouts.admin')

@section('title', 'Masuk')
@section('hide_nav', '1')

@section('content')
<div class="container login-wrap">
    <div class="row justify-content-center w-100">
        <div class="col-12 col-sm-10 col-md-6 col-lg-4">
            <div class="text-center mb-3">
                <span class="acku-logo">ACKU</span>
                <div class="text-secondary small">Masuk Admin</div>
            </div>

            <div class="card">
                <div class="card-body p-4">
                    @if ($errors->has('login'))
                        <div class="alert alert-danger" role="alert">{{ $errors->first('login') }}</div>
                    @endif

                    <form method="POST" action="{{ route('admin.login.submit') }}" data-prevent-double>
                        @csrf
                        <div class="mb-3">
                            <label for="username" class="form-label">Username</label>
                            <input type="text" id="username" name="username" value="{{ old('username') }}"
                                   class="form-control @error('username') is-invalid @enderror"
                                   autocomplete="username" autocapitalize="none" autofocus required>
                            <div class="invalid-feedback">{{ $errors->first('username') }}</div>
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" id="password" name="password"
                                   class="form-control @error('password') is-invalid @enderror"
                                   autocomplete="current-password" required>
                            <div class="invalid-feedback">{{ $errors->first('password') }}</div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 rounded-pill">Masuk</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection