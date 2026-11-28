<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Customer Login - {{ config('isp.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="d-flex flex-column">
<div class="page page-center">
    <div class="container container-tight py-4">
        <div class="text-center mb-4">
            <h1 class="h1 mb-1">{{ config('isp.name') }}</h1>
            <div class="text-secondary">Customer login</div>
        </div>
        <form class="card card-md" method="POST" action="{{ route('my.login') }}">
            @csrf
            <div class="card-body">
                @if (session('success'))
                    <div class="alert alert-success" role="alert">{{ session('success') }}</div>
                @endif
                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                @endif
                <div class="mb-3">
                    <label class="form-label">Phone ba PPPoE ID</label>
                    <input name="login" value="{{ old('login') }}" class="form-control" required autofocus>
                </div>
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <button class="btn btn-primary w-100">Login</button>
            </div>
        </form>
    </div>
</div>
</body>
</html>
