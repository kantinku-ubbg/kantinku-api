<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login Admin - Kantinku</title>
<link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body class="login-page">

<div class="login-card">

    <div class="brand">Kantinku<span>.</span></div>
    <p class="muted">KANTIN UBBG</p>

    <h1>Login Admin</h1>
    <p class="muted">Masuk untuk mengelola kantin.</p>

    @if($errors->any())
        <div class="error">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('admin.login.submit') }}">
        @csrf

        <label>Email</label>
        <input type="email" name="email" value="{{ old('email') }}"
               placeholder="Email admin" required>

        <label>Password</label>
        <input type="password" name="password"
               placeholder="Masukkan password" required>

        <button class="primary full">Masuk Dashboard</button>
    </form>

    <a href="/" class="back-link">Kembali ke menu pelanggan</a>

</div>

</body>
</html>