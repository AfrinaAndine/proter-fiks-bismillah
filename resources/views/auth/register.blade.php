<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Registrasi Karyawan · VOGILE</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/vogile.css') }}?v=20261122-logo-rectangular">
</head>
<body class="auth-page">
    <main class="register-shell">
        <a class="auth-back" href="{{ route('home') }}">← Kembali ke beranda</a>
        <form class="register-card" method="post" action="{{ route('register.store') }}">
            @csrf
            <a class="auth-logo-card auth-logo-card-compact" href="{{ route('home') }}" aria-label="VOGILE Beranda"><img src="{{ asset('images/vogile-logo.jpg') }}" alt="VOGILE — Integrated Enterprise System"></a>
            <p class="eyebrow">AKUN KARYAWAN</p>
            <h1>Registrasi VOGILE</h1>
            <p class="form-description">Gunakan kode karyawan dan email perusahaan yang telah didaftarkan Owner.</p>
            <label>Kode Karyawan<input name="employee_code" value="{{ old('employee_code') }}" required autofocus autocomplete="off" placeholder="Contoh: KY-00000000000000000001"></label>
            @error('employee_code')<small class="error">{{ $message }}</small>@enderror
            <label>Email Perusahaan<input type="email" name="email" value="{{ old('email') }}" required autocomplete="email" placeholder="nama@perusahaan.com"></label>
            @error('email')<small class="error">{{ $message }}</small>@enderror
            <label>Username<input name="username" value="{{ old('username') }}" required autocomplete="username"></label>
            @error('username')<small class="error">{{ $message }}</small>@enderror
            <label>Kata Sandi<input type="password" name="password" required autocomplete="new-password"></label>
            @error('password')<small class="error">{{ $message }}</small>@enderror
            <label>Konfirmasi Kata Sandi<input type="password" name="password_confirmation" required autocomplete="new-password"></label>
            <button class="portal-submit" type="submit">Buat Akun</button>
            <p class="auth-footnote">Sudah memiliki akun? <a href="{{ route('login') }}">Login</a></p>
            <p class="auth-security-note">Role akun diberikan otomatis berdasarkan Master Data Karyawan.</p>
        </form>
    </main>
</body>
</html>
