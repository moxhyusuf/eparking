
@extends('layouts.auth')

@section('title', 'Login')

@section('content')

<style>
    .auth-main {
        background-color: #ffffff !important;
        min-height: 100vh;
    }

    .auth-form .card {
        max-width: 480px;
        margin-left: auto;
        margin-right: auto;
        border-radius: 12px;
    }

    .logo-dishub {
        width: 130px;
        height: 130px;
        object-fit: contain;
        display: block;
        margin: 0 auto 15px;
    }

    .auth-form .card-body {
        text-align: center;
    }

    .auth-form .mb-4 h3 {
        color: #000000 !important;
    }

    .auth-form .form-label {
        display: block;
        text-align: center;
    }

    .auth-form .form-control {
        text-align: center;
    }

    .auth-footer {
        text-align: center;
    }
</style>

<div class="auth-main">
    <div class="auth-wrapper v3">
        <div class="auth-form">

            <div class="card my-5">
                <div class="card-body">

                    <div class="mb-4">
                        <img src="{{ asset('images/logo.png') }}"
                             alt="Logo Dishub"
                             class="logo-dishub">

                        <p class="text-muted mt-1 mb-0">E-Parking</p>
                        <p class="text-muted">
                            Dinas Perhubungan Kota Probolinggo
                        </p>
                    </div>

                    @if ($errors->any())
                        <div class="alert alert-danger py-2">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    @if (session('success'))
                        <div class="alert alert-success py-2">
                            {{ session('success') }}
                        </div>
                    @endif

                    <form action="{{ route('login.authenticate') }}" method="POST">
                        @csrf

                        <div class="form-group mb-3">
                            <label class="form-label">Username</label>
                            <input type="text"
                                   name="username"
                                   class="form-control"
                                   placeholder="Masukkan username"
                                   value="{{ old('username') }}"
                                   required
                                   autofocus>
                        </div>

                        <div class="form-group mb-3">
                            <label class="form-label">Password</label>
                            <input type="password"
                                   name="password"
                                   class="form-control"
                                   placeholder="Masukkan password"
                                   required>
                        </div>

                        <div class="d-grid mt-4">
                            <button type="submit" class="btn btn-primary">
                                Login
                            </button>
                        </div>
                    </form>

                </div>
            </div>

            <div class="auth-footer row">
                <div class="col my-1">
                    <p class="m-0 text-muted">
                        © {{ date('Y') }} E-PARKING | Dinas Perhubungan Kota Probolinggo
                    </p>
                </div>
            </div>

        </div>
    </div>
</div>

@endsection
