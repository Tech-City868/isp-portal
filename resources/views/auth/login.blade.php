<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - {{ config('isp.name') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('logo.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="login-bg d-flex flex-column">
<div class="page page-center">
    <div class="container container-tight py-4">
        <div class="text-center mb-4 text-white">
            <img src="{{ asset('logo.svg') }}" width="64" height="64" alt="" class="mb-2">
            <div class="fs-2 fw-bold">{{ config('isp.line1') }}</div>
            <div style="opacity:.8; letter-spacing:1px">{{ strtoupper(config('isp.line2')) }}</div>
        </div>
        <form class="card card-md" method="POST" action="/login">
            @csrf
            <div class="card-body">
                <h2 class="card-title text-center mb-3">Admin login</h2>
                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                @endif
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" value="{{ old('email') }}" class="form-control" required autofocus>
                </div>
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <label class="form-check mb-3">
                    <input type="checkbox" name="remember" class="form-check-input">
                    <span class="form-check-label">Remember me</span>
                </label>
                <button class="btn btn-primary w-100">Login</button>
            </div>
        </form>
    </div>
</div>
</body>
</html>
